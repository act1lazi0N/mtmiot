<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /**
     * Route đã nằm sau middleware "auth"; mọi người đã đăng nhập đều được đặt hàng.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            // Số di động Việt Nam: 0xxxxxxxxx hoặc +84xxxxxxxxx.
            'phone' => ['required', 'string', 'regex:/^(0|\+84)[0-9]{9}$/'],
            'address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại phải có 10 số, bắt đầu bằng 0 hoặc +84.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Cho phép khách gõ "0912 345 678" hoặc "0912.345.678".
        if (is_string($this->phone)) {
            $this->merge(['phone' => preg_replace('/[\s.\-]/', '', $this->phone)]);
        }
    }
}
