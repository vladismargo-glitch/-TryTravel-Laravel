@extends('layouts.admin')

@section('heading', 'Обращения в агентство')

@section('content')
    <ul class="admin-list">
        @forelse ($messages as $contact)
            <li class="admin-row">
                <div class="admin-row-info">
                    <h2>№{{ $contact->message_id }} · {{ $contact->name }}</h2>
                    <p>{{ \Illuminate\Support\Carbon::parse($contact->created_at)->format('d.m.Y H:i') }}</p>
                    <p>{{ \Illuminate\Support\Str::limit($contact->message, 120) }}</p>
                </div>
                <a class="admin-button" href="{{ route('admin.contacts.show', $contact->message_id) }}">Открыть обращение</a>
            </li>
        @empty
            <li class="admin-empty">Обращений пока нет.</li>
        @endforelse
    </ul>

    @include('catalog.pagination', ['tours' => $messages, 'paginationLabel' => 'Страницы списка обращений'])
@endsection
