<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider_slug' => ['required', 'string', 'exists:providers,slug'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'agree_to_rules' => ['required', 'accepted'] // 20 minutes rule acceptance
        ];
    }

    public function messages(): array
    {
        return [
            'agree_to_rules.accepted' => 'Sistem qaydaları ilə (20 dəqiqə əvvəl gəlmə) razılaşmalısınız.'
        ];
    }
}
