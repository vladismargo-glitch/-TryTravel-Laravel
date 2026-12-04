<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminContactController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $messages = DB::table('contact_messages')->orderByDesc('message_id')->paginate(12);

        if ($messages->currentPage() > $messages->lastPage()) {
            return redirect()->to($messages->url($messages->lastPage()));
        }

        return view('admin.contacts.index', ['messages' => $messages]);
    }

    public function show(string $messageId): View
    {
        $message = DB::table('contact_messages')->where('message_id', $messageId)->first();
        abort_if($message === null, 404);

        return view('admin.contacts.show', ['message' => $message]);
    }
}
