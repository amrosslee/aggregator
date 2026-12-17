<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
            ],
            'email' => [
                'required',
                'email',
            ],
            'password' => [
                'required',
                // 'confirmed',
            ],
            'phone_code' => [
                'nullable',
            ],
            'phone_number' => [
                'nullable',
            ],
            'gender' => [
                'sometimes',
            ],
            'device_name' => [
                'required',
                'string',
            ],
        ];
    }
}
