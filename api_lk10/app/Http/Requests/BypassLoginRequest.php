<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BypassLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => 'required|in:admin,staff,customer',
        ];
    }
}
