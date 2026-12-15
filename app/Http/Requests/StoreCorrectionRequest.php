<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('reason') && is_string($this->input('reason'))) {
            $this->merge([
                'reason' => trim($this->input('reason')),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'attendance_date' => ['required', 'date'],
            'proposed_status' => ['required', Rule::enum(AttendanceStatus::class)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'class_id.required' => 'Please select an assigned class.',
            'student_id.required' => 'Please select a student.',
            'attendance_date.required' => 'Please select an attendance date.',
            'proposed_status.required' => 'Please choose the proposed attendance status.',
            'reason.required' => 'Please provide a clear reason for this attendance correction.',
        ];
    }
}
