@extends('layouts.auth')

@section('heading', 'Сравнение туров')
@section('container-class', 'comparison-container')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tour-search.css') }}">
@endpush

@section('content')
    @if (session('comparison_status'))
        <p class="comparison-status" role="status">{{ session('comparison_status') }}</p>
    @endif
    @if ($removedUnavailable)
        <p>Туры, снятые с публикации, убраны из сравнения.</p>
    @endif

    @if ($tours->isEmpty())
        <p>Выбери в каталоге до трёх туров, чтобы сравнить их условия.</p>
    @else
        @if ($tours->count() === 1)
            <p>Добавь ещё один тур, чтобы сравнить предложения.</p>
        @endif
        <div class="comparison-scroll" role="region" aria-label="Таблица сравнения туров" tabindex="0">
            <table class="comparison-table">
                <thead>
                    <tr>
                        <th scope="col">Условия</th>
                        @foreach ($tours as $tour)
                            <th scope="col">
                                <img src="{{ asset($tour->image_url) }}" alt="" loading="lazy" referrerpolicy="no-referrer">
                                <a href="{{ route('tours.show', $tour->tour_id) }}">{{ $tour->title }}</a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">Цена</th>
                        @foreach ($tours as $tour)
                            <td><strong>{{ number_format((float) $tour->price, fmod((float) $tour->price, 1) ? 2 : 0, ',', ' ') }} ₽</strong></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Направление</th>
                        @foreach ($tours as $tour)
                            <td>{{ $tour->country }}, {{ $tour->destination }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Вылет</th>
                        @foreach ($tours as $tour)
                            <td>{{ $tour->departure_city }}<br>
                                <time datetime="{{ $tour->departure_date }}">{{ \Illuminate\Support\Carbon::parse($tour->departure_date)->format('d.m.Y') }}</time>
                                @unless (\App\Queries\TourCards::isBookable($tour))
                                    <br><small>Дата вылета прошла</small>
                                @endunless
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Ночей</th>
                        @foreach ($tours as $tour)
                            <td>{{ $tour->nights }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Питание</th>
                        @foreach ($tours as $tour)
                            <td>{{ $tour->meal_plan }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Оценка</th>
                        @foreach ($tours as $tour)
                            <td>{{ $tour->review_count ? number_format((float) $tour->average_rating, 1, ',', ' ').' из 5' : 'Пока без отзывов' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Выбор</th>
                        @foreach ($tours as $tour)
                            <td>@include('catalog.comparison-button')</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
    <p class="comparison-tools"><a class="site-action-button" href="{{ route('tours.index') }}">В каталог туров</a></p>
@endsection
