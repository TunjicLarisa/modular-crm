<?php

namespace App\Core\Users\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-users');
    }

    public function rules(): array
    {
        $user = $this->route('user');

        $emailRule = Rule::unique('users', 'email');

        if ($user instanceof User) {
            $emailRule->ignore($user);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                $emailRule,
            ],
        ];

        if ($this->isMethod('POST')) {
            $rules['password'] = [
                'required',
                'string',
                'min:8',
            ];
        }

        return $rules;
    }
}
