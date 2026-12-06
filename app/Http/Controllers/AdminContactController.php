<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminContactController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $messages = ContactMessage::query()->orderByDesc('message_id')->paginate(12);

        if ($messages->currentPage() > $messages->lastPage()) {
            return redirect()->to($messages->url($messages->lastPage()));
        }

        return view('admin.contacts.index', ['messages' => $messages]);
    }

    public function show(string $messageId): View
    {
        return view('admin.contacts.show', ['message' => ContactMessage::findOrFail($messageId)]);
    }
}
