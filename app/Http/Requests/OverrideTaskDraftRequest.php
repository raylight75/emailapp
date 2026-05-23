<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class OverrideTaskDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:2000'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.type' => ['sometimes', 'string', 'max:64'],
            'fields.title' => ['sometimes', 'string', 'max:500'],
            'fields.summary' => ['sometimes', 'string', 'max:5000'],
            'fields.priority' => ['sometimes', 'string', 'in:low,medium,high'],
            'fields.suggested_project' => ['sometimes', 'nullable', 'string', 'max:255'],
            'fields.suggested_team' => ['sometimes', 'nullable', 'string', 'max:255'],
            'fields.suggested_next_action' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'fields.missing_information' => ['sometimes', 'array'],
            'fields.missing_information.*' => ['string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $fields = $this->input('fields', []);

            if (! is_array($fields) || $fields === []) {
                return;
            }

            $allowedKeys = [
                'type',
                'title',
                'summary',
                'priority',
                'suggested_project',
                'suggested_team',
                'suggested_next_action',
                'missing_information',
            ];

            $provided = array_keys(array_filter(
                $fields,
                static fn ($value) => $value !== null && $value !== '',
            ));

            if (array_intersect($provided, $allowedKeys) === []) {
                $validator->errors()->add('fields', 'At least one valid field must be changed.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function changedFields(): array
    {
        return $this->input('fields', []);
    }
}
