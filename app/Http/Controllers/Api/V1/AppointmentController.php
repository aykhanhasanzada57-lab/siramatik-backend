<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Services\AppointmentService;
use App\Repositories\Contracts\ProviderRepositoryInterface;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    protected $appointmentService;
    protected $providerRepo;
    protected $appointmentRepo;

    public function __construct(
        AppointmentService $appointmentService,
        ProviderRepositoryInterface $providerRepo,
        AppointmentRepositoryInterface $appointmentRepo
    ) {
        $this->appointmentService = $appointmentService;
        $this->providerRepo = $providerRepo;
        $this->appointmentRepo = $appointmentRepo;
    }

    /**
     * Display a listing of appointments for a specific provider.
     */
    public function index(Request $request): JsonResponse
    {
        // For now, we use slug but in real app with auth we'd use auth()->user()->id
        $provider = $this->providerRepo->findBySlug($request->query('slug', 'dr-ehmed'));

        $appointments = $this->appointmentRepo->getProviderAppointments($provider->id);

        return response()->json([
            'success' => true,
            'data' => $appointments
        ]);
    }

    /**
     * Store a newly created appointment in storage.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        try {
            $isAdmin = auth('sanctum')->check();

            // Service handles the heavy lifting (validation of rules, concurrency check)
            $appointment = $this->appointmentService->bookAppointment(
                $request->input('provider_slug'),
                $request->validated(),
                $isAdmin
            );

            return response()->json([
                'success' => true,
                'message' => 'Rezervasiyanız uğurla qeydə alındı.',
                'data' => [
                    'id' => $appointment->id,
                    'customer_name' => $appointment->customer_name,
                    'booking_date' => \Carbon\Carbon::parse($appointment->booking_date)->format('Y-m-d'),
                    'start_time' => $appointment->start_time
                ]
            ], 201);

        } catch (\Exception $e) {
            // General catch for business logic exceptions (like Slot no longer available)
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422); // Use 422 for Unprocessable Entity (business rule violation)
        }
    }

    /**
     * Remove the specified appointment from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $deleted = $this->appointmentRepo->deleteAppointment($id);

            if (!$deleted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rezervasiya tapılmadı və ya artıq silinib.'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Rezervasiya uğurla silindi.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Xəta baş verdi: ' . $e->getMessage()
            ], 500);
        }
    }
}
