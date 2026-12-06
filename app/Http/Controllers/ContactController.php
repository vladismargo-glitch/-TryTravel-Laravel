<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        return view('contacts', [
            'contactValues' => array_filter($request->session()->getOldInput(), 'is_string'),
        ]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        ContactMessage::create($request->validated());

        return to_route('contacts.show', [], 303)
            ->withFragment('agency-contact')
            ->with('contact_status', 'Обращение отправлено.');
    }
}
