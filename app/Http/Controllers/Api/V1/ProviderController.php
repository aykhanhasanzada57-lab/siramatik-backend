<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\Schedule;
use App\Models\ProviderSetting;
use App\Services\SlotGeneratorService;
use App\Repositories\Contracts\ProviderRepositoryInterface;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ProviderController extends Controller
{
    protected $providerRepo;
    protected $appointmentRepo;
    protected $slotService;

    public function __construct(
        ProviderRepositoryInterface $providerRepo,
        AppointmentRepositoryInterface $appointmentRepo,
        SlotGeneratorService $slotService
    ) {
        $this->providerRepo = $providerRepo;
        $this->appointmentRepo = $appointmentRepo;
        $this->slotService = $slotService;
    }

    /**
     * Get details for the authenticated provider
     */
    public function showMe(): JsonResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $settings = ProviderSetting::firstOrCreate(['provider_id' => $provider->id]);

        return response()->json([
            'success' => true,
            'data' => [
                'provider' => $provider,
                'settings' => $settings
            ]
        ]);
    }

    /**
     * Get weekly schedule
     */
    public function getSchedule(): JsonResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $schedules = Schedule::with('breaks')
            ->where('provider_id', $provider->id)
            ->orderBy('day_of_week')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ]);
    }

    /**
     * Bulk update schedule
     */
    public function updateSchedule(Request $request): JsonResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $days = $request->input('days', []);

        foreach ($days as $day) {
            $schedule = Schedule::updateOrCreate(
                [
                    'provider_id' => $provider->id,
                    'day_of_week' => $day['day_of_week']
                ],
                [
                    'start_time' => $day['start_time'],
                    'end_time' => $day['end_time'],
                    'slot_interval' => $day['slot_interval'],
                    'is_active' => $day['is_active'],
                ]
            );

            // Handle breaks
            if (isset($day['breaks'])) {
                // Simplified: delete all and recreate
                $schedule->breaks()->delete();

                foreach ($day['breaks'] as $break) {
                    if (!empty($break['break_start']) && !empty($break['break_end'])) {
                        $schedule->breaks()->create([
                            'break_start' => $break['break_start'],
                            'break_end' => $break['break_end'],
                        ]);
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Cədvəl uğurla yeniləndi.'
        ]);
    }

    /**
     * Get specific schedule for a date (Template OR Override)
     */
    public function getDailySchedule(Request $request): JsonResponse
    {
        $request->validate(['date' => 'required|date_format:Y-m-d']);
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();

        $schedule = $this->providerRepo->getProviderSchedule($provider->id, $request->input('date'));

        return response()->json([
            'success' => true,
            'data' => $schedule
        ]);
    }

    /**
     * Save specific date override
     */
    public function updateDailySchedule(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'start_time' => 'required',
            'end_time' => 'required',
            'slot_interval' => 'required|integer',
            'is_active' => 'required|boolean'
        ]);

        $provider = Provider::where('user_id', Auth::id())->firstOrFail();

        $schedule = Schedule::updateOrCreate(
            [
                'provider_id' => $provider->id,
                'date' => $request->input('date')
            ],
            [
                'day_of_week' => null, // It's an override
                'start_time' => $request->input('start_time'),
                'end_time' => $request->input('end_time'),
                'slot_interval' => $request->input('slot_interval'),
                'is_active' => $request->input('is_active'),
            ]
        );

        if ($request->has('breaks')) {
            $schedule->breaks()->delete();
            foreach ($request->input('breaks') as $break) {
                $schedule->breaks()->create($break);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Həmin gün üçün qrafik özəlləşdirildi.'
        ]);
    }

    /**
     * Update global settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $settings = ProviderSetting::firstOrCreate(['provider_id' => $provider->id]);

        $settings->update($request->only(['max_advance_days', 'early_arrival_minutes']));

        return response()->json([
            'success' => true,
            'message' => 'Tənzimləmələr yeniləndi.'
        ]);
    }

    /**
     * Get provider details and their general schedule
     */
    public function getProvider(string $slug): JsonResponse
    {
        try {
            $provider = $this->providerRepo->findBySlug($slug);
            $settings = $this->providerRepo->getProviderSettings($provider->id);

            // Format response (could also use JsonResource here in a larger app)
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $provider->id,
                    'full_name' => $provider->full_name,
                    'slug' => $provider->slug,
                    'settings' => [
                        'max_advance_days' => $settings ? $settings->max_advance_days : 7,
                        'early_arrival_minutes' => $settings ? $settings->early_arrival_minutes : 20,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Xidmət verən tapılmadı: ' . $slug
            ], 404);
        }
    }

    /**
     * Get available slots for a specific date
     */
    public function getSlots(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d'
        ]);

        try {
            $provider = $this->providerRepo->findBySlug($slug);
            $date = $request->input('date');

            // Fetch schedule for that specific day (checks overrides first)
            $schedule = $this->providerRepo->getProviderSchedule($provider->id, $date);

            if (!$schedule) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'Bu gün üçün qrafik mövcud deyil (Qeyri-iş günüdür).'
                ]);
            }

            $settings = $this->providerRepo->getProviderSettings($provider->id);
            $bookedAppointments = $this->appointmentRepo->getAppointmentsForDate($provider->id, $date);

            // Core business logic to generate slots
            $slots = $this->slotService->generateSlots($schedule, $bookedAppointments, $settings, $date);

            return response()->json([
                'success' => true,
                'data' => $slots
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Xəta baş verdi: ' . $e->getMessage()
            ], 500);
        }
    }
}
