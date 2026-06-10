<?php

namespace App\Http\Requests\Customer;

use App\Helpers\TagHelper;
use App\Support\Constants\CustomerTier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => TagHelper::normalize($this->input('search')),
            'area' => TagHelper::normalize($this->input('area')),
            'device' => TagHelper::normalize($this->input('device')),
            'tag' => TagHelper::normalize($this->input('tag')),
            'touchpoint' => TagHelper::normalize($this->input('touchpoint')),
        ]);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', Rule::in(CustomerTier::values())],
            'relationship_stage' => ['nullable', 'integer', 'between:1,6'],
            'area' => ['nullable', 'string', 'max:100'],
            'device' => ['nullable', 'string', 'max:100'],
            'tag' => ['nullable', 'string', 'max:100'],
            'touchpoint' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.max' => 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.',
            'tier.in' => 'Hạng khách hàng không hợp lệ.',
            'relationship_stage.integer' => 'Mức quan hệ không hợp lệ.',
            'relationship_stage.between' => 'Mức quan hệ phải nằm trong khoảng từ 1 đến 6.',
            'area.max' => 'Khu vực không được vượt quá 100 ký tự.',
            'device.max' => 'Thiết bị không được vượt quá 100 ký tự.',
            'tag.max' => 'Thẻ lọc không được vượt quá 100 ký tự.',
            'per_page.integer' => 'Số bản ghi mỗi trang không hợp lệ.',
            'per_page.min' => 'Số bản ghi mỗi trang phải lớn hơn 0.',
            'per_page.max' => 'Số bản ghi mỗi trang không được vượt quá 100.',
            'page.integer' => 'Trang không hợp lệ.',
            'page.min' => 'Trang phải lớn hơn 0.',
        ];
    }
}
