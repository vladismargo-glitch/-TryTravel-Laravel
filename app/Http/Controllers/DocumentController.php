<?php

namespace App\Http\Controllers;

use App\Models\UserDocument;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator as Validation;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    private const PASSPORT_TYPES = [
        'Паспорт РФ' => [4, 6],
        'Загранпаспорт РФ' => [2, 7],
    ];

    public function index(Request $request): View
    {
        return view('documents', [
            'documents' => $request->user()->documents()->orderByDesc('document_id')->get(),
            'user' => $request->user(),
        ]);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $validator = $this->validateDocument($request);
        if ($validator->fails()) {
            return $this->form(validator: $validator);
        }

        $request->user()->documents()->create($validator->validated());

        return to_route('documents', [], 303)->with('document_status', 'Документ добавлен.');
    }

    public function edit(Request $request, string $documentId): Response
    {
        return $this->form($request->user()->documents()->findOrFail($documentId));
    }

    public function update(Request $request, string $documentId): Response|RedirectResponse
    {
        $query = $request->user()->documents()->whereKey($documentId);
        $document = $query->firstOrFail();
        $validator = $this->validateDocument($request, $document);
        if ($validator->fails()) {
            return $this->form($document, $validator);
        }

        abort_if($query->update($validator->validated()) === 0 && ! $query->exists(), 404);

        return to_route('documents', [], 303)->with('document_status', 'Изменения сохранены.');
    }

    public function confirmDelete(Request $request, string $documentId): View
    {
        return view('documents-delete', [
            'document' => $request->user()->documents()->findOrFail($documentId),
        ]);
    }

    public function destroy(Request $request, string $documentId): RedirectResponse
    {
        abort_if($request->user()->documents()->whereKey($documentId)->delete() === 0, 404);

        return to_route('documents', [], 303)->with('document_status', 'Документ удалён.');
    }

    private function validateDocument(Request $request, ?UserDocument $document = null): Validator
    {
        $data = $request->only('document_type', 'series', 'number', 'issued_at', 'expires_at');
        $data += $document?->only(['issued_at', 'expires_at']) ?? [];
        $type = $data['document_type'] ?? '';
        $lengths = is_string($type) ? (self::PASSPORT_TYPES[$type] ?? null) : null;
        if ($lengths && is_string($data['series'] ?? null)) {
            $data['series'] = str_replace(' ', '', $data['series']);
        }

        return Validation::make($data, [
            'document_type' => ['bail', 'required', 'string', Rule::in($this->documentTypes($document))],
            'series' => $lengths ? ['bail', 'required', 'string', 'digits:'.$lengths[0]] : ['nullable', 'string', 'max:30'],
            'number' => $lengths ? ['bail', 'required', 'string', 'digits:'.$lengths[1]] : ['required', 'string', 'max:40'],
            'issued_at' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.today('Asia/Tomsk')->toDateString()],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ], [
            'required' => 'Заполни поле «:attribute».',
            'string' => 'Проверь поле «:attribute».',
            'max' => 'В поле «:attribute» допустимо не более :max символов.',
            'date_format' => 'Проверь дату в поле «:attribute».',
            'after_or_equal' => 'Проверь год в поле «:attribute».',
            'issued_at.before_or_equal' => 'Дата выдачи не может быть позже сегодняшнего дня.',
            'document_type.in' => 'Выбери тип документа из списка.',
            'digits' => 'Требуемое количество цифр в поле «:attribute» — :digits.',
        ], [
            'document_type' => 'Тип документа',
            'series' => 'Серия',
            'number' => 'Номер',
            'issued_at' => 'Дата выдачи',
            'expires_at' => 'Действителен до',
        ])->after(function (Validator $validator): void {
            $data = $validator->getData();
            if (! $validator->errors()->hasAny(['issued_at', 'expires_at'])
                && isset($data['issued_at'], $data['expires_at'])
                && $data['expires_at'] < $data['issued_at']) {
                $validator->errors()->add('expires_at', 'Дата окончания действия не может быть раньше даты выдачи.');
            }
        });
    }

    private function documentTypes(?UserDocument $document): array
    {
        $types = array_keys(self::PASSPORT_TYPES);
        if ($document && ! isset(self::PASSPORT_TYPES[$document->document_type])) {
            $types[] = $document->document_type;
        }

        return $types;
    }

    private function form(?UserDocument $document = null, ?Validator $validator = null): Response
    {
        $values = array_replace($document?->getAttributes() ?? [], $validator?->getData() ?? []);

        return response()->view('documents-form', [
            'document' => $document,
            'values' => $values,
            'documentTypes' => $this->documentTypes($document),
            'passportTypes' => array_keys(self::PASSPORT_TYPES),
            'latestIssueDate' => today('Asia/Tomsk')->toDateString(),
            'errors' => $validator?->errors() ?? new MessageBag,
        ], $validator ? 422 : 200)->header('Cache-Control', 'private, no-store');
    }
}
