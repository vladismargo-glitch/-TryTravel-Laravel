<?php

namespace App\Http\Controllers;

use App\Queries\TourCards;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TourComparisonController extends Controller
{
    private const LIMIT = 3;

    public function index(Request $request): View
    {
        $ids = $request->session()->get('tour_comparison', []);
        $tours = TourCards::query()->whereIn('tours.tour_id', $ids)
            ->whereNull('tours.archived_at')->get()->keyBy('tour_id');

        $selected = collect($ids)->map(fn (string $id) => $tours->get($id))->filter()->values();
        $request->session()->put('tour_comparison', $selected->map(fn (object $tour): string => (string) $tour->tour_id)->all());

        return view('catalog.comparison', [
            'tours' => $selected->map(fn (object $tour) => TourCards::forDisplay($tour, $ids)),
            'removedUnavailable' => $selected->count() < count($ids),
        ]);
    }

    public function store(Request $request, string $tourId): RedirectResponse
    {
        $ids = $request->session()->get('tour_comparison', []);
        $available = DB::table('tours')->whereIn('tour_id', [...$ids, $tourId])
            ->whereNull('archived_at')->pluck('tour_id')->map(fn ($id): string => (string) $id)->all();
        $ids = array_values(array_intersect($ids, $available));

        abort_unless(in_array($tourId, $available, true), 404);

        if (in_array($tourId, $ids, true)) {
            return $this->returnToPage('Этот тур уже в сравнении.');
        }

        if (count($ids) >= self::LIMIT) {
            return $this->returnToPage('Можно сравнить до трёх туров. Убери один, чтобы добавить другой.');
        }

        $request->session()->put('tour_comparison', [...$ids, $tourId]);

        return $this->returnToPage('Тур добавлен к сравнению.');
    }

    public function destroy(Request $request, string $tourId): RedirectResponse
    {
        $ids = $request->session()->get('tour_comparison', []);
        $request->session()->put('tour_comparison', array_values(array_diff($ids, [$tourId])));

        return $this->returnToPage('Тур убран из сравнения.');
    }

    private function returnToPage(string $message): RedirectResponse
    {
        $previous = url()->previous();
        $target = str_starts_with($previous, rtrim(url('/'), '/').'/')
            ? $previous
            : route('tour-comparison.index');

        return redirect()->to($target, 303)->with('comparison_status', $message);
    }
}
