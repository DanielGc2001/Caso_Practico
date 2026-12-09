<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Exceptions\Reservations\ReservationException;
use App\Models\Reservation;
use App\Services\ReservationService;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vista web (Blade) del mismo flujo de reservas que expone la API.
 * Reutiliza el ReservationService: la lógica de negocio vive en un solo
 * lugar y los dos "frontends" (web por subdominio y API con JWT) la invocan.
 *
 *   Personal → tablero por estados (pendiente, confirmada, en curso, finalizada).
 *   Huésped  → "Mis reservas".
 */
class ReservationController extends Controller
{
    private const WITH = ['user', 'stays.room', 'stays.roomType'];

    public function __construct(private readonly ReservationService $reservations)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return view('reservations.mine', [
                'reservations' => Reservation::where('user_id', $user->id)
                    ->with(self::WITH)
                    ->latest('id')
                    ->paginate(15),
            ]);
        }

        $columns = [
            ReservationStatus::Pendiente->value => Reservation::with(self::WITH)
                ->where('status', ReservationStatus::Pendiente)->orderBy('created_at')->get(),
            ReservationStatus::Confirmada->value => Reservation::with(self::WITH)
                ->where('status', ReservationStatus::Confirmada)->orderBy('check_in')->get(),
            ReservationStatus::EnCurso->value => Reservation::with(self::WITH)
                ->where('status', ReservationStatus::EnCurso)->orderBy('check_out')->get(),
            ReservationStatus::Finalizada->value => Reservation::with(self::WITH)
                ->where('status', ReservationStatus::Finalizada)->latest('checked_out_at')->take(8)->get(),
        ];

        $cancelled = Reservation::with(['user', 'history'])
            ->where('status', ReservationStatus::Cancelada)
            ->latest('cancelled_at')
            ->take(10)
            ->get();

        return view('reservations.board', [
            'columns' => $columns,
            'cancelled' => $cancelled,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'guests' => ['required', 'integer', 'min:1', 'max:50'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ], [
            'check_in.after_or_equal' => 'La fecha de llegada no puede estar en el pasado.',
            'check_out.after' => 'La fecha de salida debe ser posterior a la de llegada.',
        ]);

        try {
            $reservation = $this->reservations->placeReservation(
                $request->user(), $data['check_in'], $data['check_out'],
                [['room_type_id' => $data['room_type_id'], 'quantity' => $data['quantity']]],
                (int) $data['guests'],
            )['reservation'];
        } catch (ReservationException $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }

        $minutes = config('reservations.pending_ttl_minutes');

        return redirect()->route('reservations.index')
            ->with('status', "Reserva {$reservation->code} creada por \${$reservation->total}. Tienes {$minutes} minutos para pagarla.");
    }

    public function pay(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('pay', $reservation);

        return $this->attempt(function () use ($request, $reservation) {
            $reservation = $this->reservations->pay($reservation, ['card_token' => 'tok_visa'], $request->user());

            return "Pago aprobado para {$reservation->code} ({$reservation->payment_reference}).";
        });
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReservationStatus::class)]]);
        $to = ReservationStatus::from($data['status']);

        Gate::authorize('updateStatus', [$reservation, $to]);

        return $this->attempt(function () use ($request, $reservation, $to) {
            $reservation = $this->reservations->changeStatus($reservation, $to, $request->user());

            return "Reserva {$reservation->code} → {$to->label()}.";
        });
    }

    /** POST /reservas/liberar-vencidas — la recepción libera ya las pendientes sin pago de SU hotel. */
    public function expire(TenantManager $tenancy): RedirectResponse
    {
        $minutes = (int) config('reservations.pending_ttl_minutes');
        $count = $this->reservations->expirePending($minutes, $tenancy->id());

        return back()->with('status', $count === 0
            ? "No hay reservas pendientes con más de {$minutes} minutos sin pago."
            : "Se liberaron {$count} reserva(s) pendientes sin pago.");
    }

    /** Traduce los errores de negocio a mensajes en pantalla. */
    private function attempt(callable $action): RedirectResponse
    {
        try {
            return back()->with('status', $action());
        } catch (ReservationException $e) {
            return back()->withErrors(['reservation' => $e->getMessage()]);
        }
    }
}
