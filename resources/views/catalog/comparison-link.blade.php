<div class="comparison-tools">
    <a class="comparison-button" href="{{ route('tour-comparison.index') }}">
        Сравнение туров ({{ $comparisonCount }})
    </a>
    @if (session('comparison_status'))
        <p class="comparison-status" role="status">{{ session('comparison_status') }}</p>
    @endif
</div>
