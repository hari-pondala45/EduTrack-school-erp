<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPrincipal() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('decision_reason') && is_string($this->input('decision_reason'))) {
            $this->merge([
                'decision_reason' => trim($this->input('decision_reason')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $isRejection = $this->routeIs('principal.requests.reject');

        return [
            'decision_reason' => $isRejection
                ? ['required', 'string', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision_reason.required' => 'A rejection reason is required when rejecting a correction request.',
        ];
    }
}
