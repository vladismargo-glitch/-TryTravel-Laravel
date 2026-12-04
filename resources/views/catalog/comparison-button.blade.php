@php($selectedForComparison = in_array((string) $tour->tour_id, session('tour_comparison', []), true))

<form class="comparison-form" method="post"
    action="{{ route($selectedForComparison ? 'tour-comparison.destroy' : 'tour-comparison.store', $tour->tour_id) }}">
    @csrf
    @if ($selectedForComparison)
        @method('DELETE')
    @endif
    <button class="comparison-button{{ $selectedForComparison ? ' comparison-button-selected' : '' }}" type="submit"
        aria-label="{{ $selectedForComparison ? 'Убрать из сравнения' : 'Сравнить' }} — {{ $tour->title }}">
        {{ $selectedForComparison ? 'Убрать из сравнения' : 'Сравнить' }}
    </button>
</form>
