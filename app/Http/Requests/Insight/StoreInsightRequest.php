<?php

namespace App\Http\Requests\Insight;

use App\Support\Constants\InsightSource;
use App\Support\Constants\InsightTagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInsightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'recorded_at' => $this->input('recorded_at', $this->input('recordedAt')),
            'recorded_by' => $this->input('recorded_by', $this->input('recordedById')),
            'relationship_stage' => $this->input('relationship_stage', $this->input('relationshipStage')),
            'source' => InsightSource::normalize($this->input('source')),
            'tags' => $this->input('tags', $this->input('insights', [])),
        ]);
    }

    public function rules(): array
    {
        return [
            'recorded_at' => ['nullable', 'date'],
            'recorded_by' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['required', Rule::in(InsightSource::values())],
            'relationship_stage' => ['nullable', 'integer', 'between:1,6'],
            'tags' => ['required', 'array'],
            'tags.*' => ['nullable', 'array'],
            'tags.*.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unknownTypes = array_diff(
                array_keys($this->input('tags', [])),
                array_keys(InsightTagType::requestMap())
            );

            if ($unknownTypes !== []) {
                $validator->errors()->add('tags', 'Nhom insight khong hop le.');
            }

            $hasTag = collect($this->input('tags', []))
                ->flatten()
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->isNotEmpty();

            if (! $hasTag) {
                $validator->errors()->add('tags', 'Vui long nhap it nhat mot insight.');
            }
        });
    }
}
