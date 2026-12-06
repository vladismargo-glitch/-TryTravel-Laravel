@extends('layouts.auth')

@section('heading', $document ? 'Редактирование документа' : 'Добавление документа')

@section('content')
    <form class="auth-form" method="post" autocomplete="off"
        action="{{ $document ? route('documents.update', $document->document_id) : route('documents.store') }}">
        @csrf
        @if ($document)
            @method('PATCH')
        @endif

        @php($selectedType = $values['document_type'] ?? '')
        <div class="auth-group">
            <label class="auth-label" for="document_type">Тип документа</label>
            <select class="auth-input" id="document_type" name="document_type" required
                @if ($errors->has('document_type')) aria-invalid="true" @endif>
                <option value="">Выбери тип документа</option>
                @foreach ($documentTypes as $type)
                    <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <small>Для паспорта РФ введи 4 цифры серии и 6 цифр номера, для загранпаспорта РФ — 2 цифры серии и 7 цифр номера.</small>
        </div>

        @foreach ([
            'series' => ['Серия', 'text', 30, ! $document || in_array($document->document_type, $passportTypes, true)],
            'number' => ['Номер', 'text', 40, true],
            'issued_at' => ['Дата выдачи', 'date', null, false],
            'expires_at' => ['Действителен до', 'date', null, false],
        ] as $field => [$label, $type, $maxLength, $required])
            @php($value = $values[$field] ?? '')
            <div class="auth-group">
                <label class="auth-label" for="{{ $field }}">{{ $label }}</label>
                <input class="auth-input" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}"
                    value="{{ is_string($value) ? $value : '' }}"
                    @if ($maxLength) maxlength="{{ $maxLength }}" @endif
                    @if (in_array($field, ['series', 'number'], true) && (! $document || in_array($selectedType, $passportTypes, true))) inputmode="numeric" @endif
                    @if ($type === 'date') min="1000-01-01" @endif
                    @if ($field === 'issued_at') max="{{ $latestIssueDate }}" @endif
                    @if ($errors->has($field)) aria-invalid="true" @endif
                    @required($required)>
            </div>
        @endforeach

        <button type="submit" class="auth-submit">Сохранить</button>
    </form>
    <p class="auth-alt-text"><a class="auth-link" href="{{ route('documents') }}">Отмена</a></p>
@endsection
