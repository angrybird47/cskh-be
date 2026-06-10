<?php

namespace App\Http\Requests\Customer;

use App\Helpers\PhoneHelper;
use App\Models\Customer;
use App\Support\Constants\CustomerPreferenceTagType;
use App\Support\Constants\CustomerStatus;
use App\Support\Constants\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => PhoneHelper::normalize($this->input('phone')),
            ]);
        }

        $payload = [
            'frequency_at' => $this->input('frequency_at', $this->input('frequencyAt')),
            'last_order_at' => $this->input('last_order_at', $this->input('lastOrder')),
        ];

        if ($this->has('profile')) {
            $payload['profile'] = $this->profilePayload();
        }

        $this->merge($payload);
    }

    public function rules(): array
    {
        /** @var Customer|null $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')->ignore($customer?->id),
            ],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(CustomerStatus::values())],
            'frequency' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'frequency_at' => ['sometimes', 'nullable', 'date'],
            'last_order_at' => ['sometimes', 'nullable', 'date'],
            'profile' => ['sometimes', 'array'],
            'profile.birthday' => ['nullable', 'date'],
            'profile.gender' => ['nullable', Rule::in(Gender::values())],
            'profile.occupation' => ['nullable', 'string', 'max:255'],
            'profile.company' => ['nullable', 'string', 'max:255'],
            'profile.area' => ['nullable', 'string', 'max:255'],
            'profile.behavior_group' => ['nullable', 'string', 'max:255'],
            'profile.device' => ['nullable', 'string', 'max:255'],
            'profile.time_preference' => ['nullable', 'string', 'max:255'],
            'profile.venue_types' => ['nullable', 'array'],
            'profile.venue_types.*' => ['nullable', 'string', 'max:100'],
            'profile.group_size' => ['nullable', 'string', 'max:255'],
            'profile.advance_booking' => ['nullable', 'string', 'max:255'],
            'preference_tags' => ['sometimes', 'array'],
            ...$this->preferenceTagRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên khách hàng.',
            'name.max' => 'Tên khách hàng không được vượt quá 255 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.max' => 'Số điện thoại không được vượt quá 30 ký tự.',
            'phone.unique' => 'Số điện thoại đã tồn tại.',
            'email.email' => 'Email không đúng định dạng.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'status.required' => 'Vui lòng chọn trạng thái khách hàng.',
            'status.in' => 'Trạng thái khách hàng không hợp lệ.',
            'profile.array' => 'Thông tin hồ sơ không hợp lệ.',
            'profile.birthday.date' => 'Ngày sinh không hợp lệ.',
            'profile.gender.in' => 'Giới tính không hợp lệ.',
            'preference_tags.array' => 'Danh sách thẻ sở thích không hợp lệ.',
            'preference_tags.*.array' => 'Nhóm thẻ sở thích không hợp lệ.',
            'preference_tags.*.*.string' => 'Giá trị thẻ sở thích không hợp lệ.',
            'preference_tags.*.*.max' => 'Giá trị thẻ sở thích không được vượt quá 100 ký tự.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unknownTypes = array_diff(
                array_keys($this->input('preference_tags', [])),
                CustomerPreferenceTagType::values()
            );

            if ($unknownTypes !== []) {
                $validator->errors()->add('preference_tags', 'Nhóm thẻ sở thích không hợp lệ.');
            }
        });
    }

    private function preferenceTagRules(): array
    {
        $rules = [];

        foreach (CustomerPreferenceTagType::values() as $type) {
            $rules["preference_tags.{$type}"] = ['nullable', 'array'];
            $rules["preference_tags.{$type}.*"] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    private function profilePayload(): mixed
    {
        $profile = $this->input('profile');

        if (! is_array($profile)) {
            return $profile;
        }

        foreach ([
            'timePreference' => 'time_preference',
            'venueTypes' => 'venue_types',
            'groupSize' => 'group_size',
            'advanceBooking' => 'advance_booking',
            'behaviorGroup' => 'behavior_group',
        ] as $camel => $snake) {
            if (array_key_exists($camel, $profile) && ! array_key_exists($snake, $profile)) {
                $profile[$snake] = $profile[$camel];
            }

            unset($profile[$camel]);
        }

        return $profile;
    }
}
