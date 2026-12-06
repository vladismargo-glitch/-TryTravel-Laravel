<?php

namespace App\Http\Controllers;

use App\Queries\TourCards;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class BookingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $bookings = $user->bookings()
            ->join('tours', 'tours.tour_id', '=', 'bookings.tour_id')
            ->join('destinations', 'destinations.destination_id', '=', 'tours.destination_id')
            ->select('bookings.booking_id', 'bookings.checking', 'bookings.created_at',
                'tours.title', 'tours.departure_city', 'tours.departure_date', 'tours.nights',
                'tours.meal_plan', 'tours.archived_at', 'destinations.country', 'destinations.name as destination')
            ->orderByDesc('bookings.created_at')
            ->orderByDesc('bookings.booking_id')
            ->paginate(12);

        if ($bookings->currentPage() > $bookings->lastPage()) {
            return redirect()->to($bookings->url($bookings->lastPage()));
        }

        return view('account', ['bookings' => $bookings, 'user' => $user]);
    }

    public function create(Request $request, string $tourId): View
    {
        $tour = TourCards::query()->where('tours.tour_id', $tourId)->first();
        abort_if($tour === null, 404);

        return view('booking', [
            'tour' => $tour,
            'bookable' => TourCards::isBookable($tour),
            'alreadyRequested' => DB::table('bookings')->where([
                'user_id' => $request->user()->getKey(),
                'tour_id' => $tour->tour_id,
            ])->exists(),
        ]);
    }

    public function store(Request $request, string $tourId): RedirectResponse
    {
        $user = $request->user();
        $confirmation = null;

        $response = DB::transaction(function () use ($tourId, $user, &$confirmation): RedirectResponse {
            $confirmation = null;
            // Lock the tour so simultaneous submissions cannot create duplicate requests.
            $tour = DB::table('tours')->where('tour_id', $tourId)
                ->lockForUpdate()->first(['tour_id', 'title', 'archived_at', 'departure_date']);
            abort_if($tour === null, 404);

            if ($user->bookings()->where('tour_id', $tour->tour_id)->exists()) {
                return to_route('account', [], 303)->with('booking_status', 'Ты уже подал заявку на этот тур.');
            }

            if (! TourCards::isBookable($tour)) {
                return to_route('bookings.create', ['tourId' => $tour->tour_id], 303);
            }

            $booking = $user->bookings()->create(['tour_id' => $tour->tour_id]);
            $confirmation = [$booking->getKey(), $tour->title, $tour->departure_date];

            return to_route('account', [], 303)->with('booking_status', 'Заявка отправлена.');
        }, 3);

        if ($confirmation !== null) {
            [$number, $title, $date] = $confirmation;
            $departure = Carbon::parse($date)->format('d.m.Y');
            $account = route('account');
            $body = "Мы получили заявку №{$number} на тур «{$title}».\nДата вылета: {$departure}.\n\n"
                ."Заявка ожидает подтверждения. Проверить её состояние можно в личном кабинете: {$account}";

            try {
                Mail::raw($body, fn ($message) => $message->to($user->email)->subject('TryTravel — заявка получена'));
            } catch (TransportExceptionInterface $exception) {
                report($exception);

                return $response->with('booking_status', 'Заявка отправлена. Письмо не удалось отправить.');
            }
        }

        return $response;
    }
}
