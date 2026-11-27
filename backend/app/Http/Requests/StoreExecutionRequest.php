<?php

namespace App\Http\Requests;

use App\Enums\ExecutionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExecutionRequest extends FormRequest
{
    /**
     * Authorization is handled by the VerifyMonitorToken middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'workflow_id' => ['required', 'string', 'max:64'],
            'workflow_name' => ['required', 'string', 'max:255'],
            'execution_id' => ['nullable', 'string', 'max:64'],
            'status' => ['required', Rule::enum(ExecutionStatus::class)],
            'mode' => ['nullable', 'string', 'max:30'],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'error_message' => ['nullable', 'string', 'max:5000'],
            'error_node' => ['nullable', 'string', 'max:255'],
            'payload' => ['nullable', 'array'],
        ];
    }

    /**
     * n8n expressions often send numeric ids and empty strings; normalize them.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['workflow_id', 'execution_id', 'started_at', 'finished_at', 'error_message', 'error_node', 'mode'] as $field) {
            $value = $this->input($field);

            if (is_int($value)) {
                $normalized[$field] = (string) $value;
            } elseif ($value === '') {
                $normalized[$field] = null;
            }
        }

        $this->merge($normalized);
    }
}
