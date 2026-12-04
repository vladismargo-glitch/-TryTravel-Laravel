<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Укажи имя.',
            'name.max' => 'Имя должно содержать не более 100 символов.',
            'email.required' => 'Укажи адрес электронной почты.',
            'email.email' => 'Проверь формат адреса электронной почты.',
            'email.max' => 'Адрес электронной почты слишком длинный.',
            'message.required' => 'Напиши сообщение.',
            'message.max' => 'Сообщение должно содержать не более 2000 символов.',
        ]);

        DB::table('contact_messages')->insert($data);

        return to_route('contacts.show', [], 303)
            ->withFragment('agency-contact')
            ->with('contact_status', 'Обращение отправлено.');
    }
}
