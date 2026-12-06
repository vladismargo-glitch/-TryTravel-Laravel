<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Укажи имя.',
            'name.max' => 'Имя должно содержать не более 100 символов.',
            'email.required' => 'Укажи адрес электронной почты.',
            'email.email' => 'Проверь формат адреса электронной почты.',
            'email.max' => 'Адрес электронной почты слишком длинный.',
            'message.required' => 'Напиши сообщение.',
            'message.max' => 'Сообщение должно содержать не более 2000 символов.',
        ];
    }
}
