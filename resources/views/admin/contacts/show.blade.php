@extends('layouts.admin')

@section('heading', 'Обращение №'.$message->message_id)

@section('content')
    <dl class="admin-contact-details">
        <div>
            <dt>Отправитель</dt>
            <dd>{{ $message->name }}</dd>
        </div>
        <div>
            <dt>Email для ответа</dt>
            <dd>{{ $message->email }}</dd>
        </div>
        <div>
            <dt>Получено</dt>
            <dd>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('d.m.Y H:i') }}</dd>
        </div>
    </dl>
    <h2 class="admin-contact-heading">Сообщение</h2>
    <p class="admin-contact-copy">{{ $message->message }}</p>
    <p class="auth-alt-text"><a class="auth-link" href="{{ route('admin.contacts.index') }}">К списку обращений</a></p>
@endsection
