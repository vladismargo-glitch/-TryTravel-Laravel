<form class="comparison-form" method="post"
    action="{{ route($tour->selectedForComparison ? 'tour-comparison.destroy' : 'tour-comparison.store', $tour->tour_id) }}">
    @csrf
    @if ($tour->selectedForComparison)
        @method('DELETE')
    @endif
    <button class="comparison-button{{ $tour->selectedForComparison ? ' comparison-button-selected' : '' }}" type="submit"
        aria-label="{{ $tour->selectedForComparison ? 'Убрать из сравнения' : 'Сравнить' }} — {{ $tour->title }}">
        {{ $tour->selectedForComparison ? 'Убрать из сравнения' : 'Сравнить' }}
    </button>
</form>
