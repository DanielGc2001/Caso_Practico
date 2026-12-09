<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel de inicio. El personal ve los indicadores del hotel;
 * el huésped, un resumen de sus propias reservas.
 */
class DashboardController extends Controller
{
    /** Estados en los que la reserva ya está pagada. */
    private const PAID = ['confirmada', 'en_curso', 'finalizada'];

    public function __invoke(Request $request, TenantManager $tenancy): View|RedirectResponse
    {
        $tenant = $tenancy->tenant() ?? $request->user()?->tenant;

        if (! $tenant) {
            // Usuario autenticado sin hotel → volver al landing central.
            return redirect('/');
        }

        if (! $tenancy->tenant()) {
            // Dominio central con hotel propio → su subdominio.
            return redirect()->to($tenant->url($request, '/panel'));
        }

        $user = $request->user();

        return $user->isStaff()
            ? $this->staffPanel()
            : $this->guestPanel($user);
    }

    private function staffPanel(): View
    {
        $today = today()->toDateString();

        $totals = Reservation::query()
            ->selectRaw('status, COUNT(*) AS reservations, COALESCE(SUM(total), 0) AS amount')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($row) => $row->status->value);

        $byStatus = collect(ReservationStatus::cases())->map(fn (ReservationStatus $status) => [
            'status' => $status,
            'reservations' => (int) ($totals[$status->value]->reservations ?? 0),
            'amount' => (float) ($totals[$status->value]->amount ?? 0),
        ]);

        // Ocupación de esta noche: habitaciones con una estadía activa que cubre hoy.
        $occupiedTonight = ReservationRoom::where('is_active', true)
            ->where('check_in', '<=', $today)
            ->where('check_out', '>', $today)
            ->pluck('room_id');

        $activeRooms = Room::where('is_active', true)->count();

        $occupancyByType = RoomType::orderBy('nightly_rate')
            ->withCount(['rooms as active_rooms' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->map(fn (RoomType $type) => [
                'name' => $type->name,
                'occupied' => Room::where('room_type_id', $type->id)->whereIn('id', $occupiedTonight)->count(),
                'total' => $type->active_rooms,
            ]);

        $arrivals = Reservation::with(['user', 'stays.room', 'stays.roomType'])
            ->where('status', ReservationStatus::Confirmada)
            ->whereDate('check_in', '<=', $today)
            ->orderBy('check_in')
            ->get();

        $departures = Reservation::with(['user', 'stays.room', 'stays.roomType'])
            ->where('status', ReservationStatus::EnCurso)
            ->whereDate('check_out', '<=', $today)
            ->orderBy('check_out')
            ->get();

        return view('panel.staff', [
            'revenue' => $byStatus->whereIn('status.value', self::PAID)->sum('amount'),
            'inHouse' => $byStatus->firstWhere('status', ReservationStatus::EnCurso)['reservations'],
            'arrivalsCount' => $arrivals->count(),
            'occupancy' => $activeRooms > 0 ? (int) round($occupiedTonight->unique()->count() * 100 / $activeRooms) : 0,
            'occupiedRooms' => $occupiedTonight->unique()->count(),
            'activeRooms' => $activeRooms,
            'byStatus' => $byStatus,
            'occupancyByType' => $occupancyByType,
            'arrivals' => $arrivals,
            'departures' => $departures,
        ]);
    }

    private function guestPanel(User $user): View
    {
        $mine = Reservation::where('user_id', $user->id);

        $next = (clone $mine)
            ->whereIn('status', [ReservationStatus::Pendiente->value, ReservationStatus::Confirmada->value])
            ->whereDate('check_in', '>=', today())
            ->orderBy('check_in')
            ->first();

        return view('panel.guest', [
            'spent' => (float) (clone $mine)->whereIn('status', self::PAID)->sum('total'),
            'next' => $next,
            'toPay' => (clone $mine)->where('status', ReservationStatus::Pendiente->value)->count(),
            'finished' => (clone $mine)->where('status', ReservationStatus::Finalizada->value)->count(),
            'latest' => (clone $mine)->with(['stays.room', 'stays.roomType'])->latest('id')->take(5)->get(),
        ]);
    }
}
