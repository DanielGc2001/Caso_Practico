<?php

namespace App\Http\Controllers;

use App\Exceptions\Reservations\ReservationException;
use App\Http\Requests\StoreRoomTypeRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catálogo de habitaciones del hotel (vista web).
 * Todos ven la disponibilidad por fechas; el huésped reserva desde la tarjeta
 * y el administrador edita tarifas, capacidad y habitaciones en mantenimiento.
 */
class RoomCatalogController extends Controller
{
    public function __construct(private readonly ReservationService $reservations)
    {
    }

    public function index(Request $request): View
    {
        $checkIn = $request->query('check_in', today()->toDateString());
        $checkOut = $request->query('check_out', today()->addDay()->toDateString());
        $user = $request->user();

        $availabilityError = null;
        try {
            $availability = $this->reservations->availability($checkIn, $checkOut)->keyBy('room_type_id');
        } catch (ReservationException $e) {
            $availability = collect();
            $availabilityError = $e->getMessage();
        }

        $types = RoomType::query()
            ->when(! $user->isStaff(), fn ($q) => $q->active())
            ->with(['rooms' => fn ($q) => $q->orderBy('number')])
            ->orderBy('nightly_rate')
            ->get();

        return view('rooms.index', [
            'types' => $types,
            'availability' => $availability,
            'availabilityError' => $availabilityError,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'nights' => $availability->first()['nights'] ?? null,
        ]);
    }

    /** POST /habitaciones/tipos — solo admin. */
    public function storeType(StoreRoomTypeRequest $request): RedirectResponse
    {
        $type = RoomType::create($request->validated());

        return back()->with('status', "Tipo de habitación \"{$type->name}\" agregado.");
    }

    /** PUT /habitaciones/tipos/{roomType} — solo admin. */
    public function updateType(StoreRoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        $roomType->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', "\"{$roomType->name}\" actualizado.");
    }

    /** POST /habitaciones/tipos/{roomType}/habitaciones — agrega una habitación física. */
    public function storeRoom(Request $request, RoomType $roomType): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:10',
                \Illuminate\Validation\Rule::unique('rooms', 'number')->where('tenant_id', $roomType->tenant_id)],
            'floor' => ['nullable', 'integer', 'min:0', 'max:200'],
        ]);

        $roomType->rooms()->create($data + ['floor' => $data['floor'] ?? 1]);

        return back()->with('status', "Habitación {$data['number']} agregada a \"{$roomType->name}\".");
    }

    /** PATCH /habitaciones/{room}/mantenimiento — activa o saca de servicio una habitación. */
    public function toggleRoom(Room $room): RedirectResponse
    {
        $room->update(['is_active' => ! $room->is_active]);

        return back()->with('status', $room->is_active
            ? "Habitación {$room->number} disponible otra vez."
            : "Habitación {$room->number} en mantenimiento: no se ofrecerá en nuevas reservas.");
    }
}
