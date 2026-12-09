<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ReservationService;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pantallas web por rol: panel, habitaciones, tablero de la recepción y "Mis reservas".
 */
class WebScreensTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $andes;
    private Tenant $pacifico;
    private User $admin;
    private User $reception;
    private User $guest;
    private RoomType $suite;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->andes = Tenant::create(['name' => 'Hotel Andes', 'slug' => 'andes']);
        $this->pacifico = Tenant::create(['name' => 'Hotel Pacífico', 'slug' => 'pacifico']);
        $this->admin = $this->user($this->andes, 'admin', 'ana@andes.test');
        $this->reception = $this->user($this->andes, 'recepcionista', 'rita@andes.test');
        $this->guest = $this->user($this->andes, 'huesped', 'hugo@andes.test');

        $this->suite = $this->andes->roomTypes()->create(['code' => 'SUI', 'name' => 'Suite', 'capacity' => 2, 'nightly_rate' => 150]);
        $this->room = $this->andes->rooms()->create(['room_type_id' => $this->suite->id, 'number' => '401']);
    }

    private function user(Tenant $tenant, string $role, string $email): User
    {
        return User::create(['name' => ucfirst(strtok($email, '@')), 'email' => $email, 'password' => 'password', 'tenant_id' => $tenant->id, 'role' => $role]);
    }

    /** Crea una reserva con el mismo servicio que usa la app. */
    private function book(User $user, int $from = 2, int $to = 4): Reservation
    {
        app(TenantManager::class)->setTenant($this->andes);
        $reservation = app(ReservationService::class)->placeReservation(
            $user, today()->addDays($from)->toDateString(), today()->addDays($to)->toDateString(),
            [['room_type_id' => $this->suite->id, 'quantity' => 1]], 2,
        )['reservation'];
        $this->app->forgetInstance(TenantManager::class);

        return $reservation;
    }

    public function test_staff_panel_shows_hotel_indicators(): void
    {
        $this->book($this->guest);

        $this->actingAs($this->reception)->get('http://andes.localhost/panel')
            ->assertOk()
            ->assertSee('Panel del hotel')
            ->assertSee('Ocupación esta noche')
            ->assertSee('Reservas por estado');
    }

    public function test_guest_panel_shows_their_own_summary(): void
    {
        $reservation = $this->book($this->guest);

        $this->actingAs($this->guest)->get('http://andes.localhost/panel')
            ->assertOk()
            ->assertSee('Mi panel')
            ->assertSee($reservation->code)
            ->assertDontSee('Ocupación esta noche');
    }

    public function test_old_dashboard_url_redirects_to_panel(): void
    {
        $this->actingAs($this->guest)->get('http://andes.localhost/dashboard')->assertRedirect('/panel');
    }

    public function test_reception_sees_the_board_and_guest_sees_only_their_reservations(): void
    {
        $mine = $this->book($this->guest, 2, 4);
        $other = $this->book($this->user($this->andes, 'huesped', 'paola@andes.test'), 5, 7);

        $this->actingAs($this->reception)->get('http://andes.localhost/reservas')
            ->assertOk()
            ->assertSee('Tablero de reservas')
            ->assertSee($mine->code)
            ->assertSee($other->code);

        $this->actingAs($this->guest)->get('http://andes.localhost/reservas')
            ->assertOk()
            ->assertSee('Mis reservas')
            ->assertSee($mine->code)
            ->assertDontSee($other->code);
    }

    public function test_reception_registers_payment_and_check_in_from_the_board(): void
    {
        $reservation = $this->book($this->guest, 0, 2);

        $this->actingAs($this->reception)->from('http://andes.localhost/reservas')
            ->put("http://andes.localhost/reservas/{$reservation->id}/estado", ['status' => 'confirmada'])
            ->assertSessionHas('status');

        $this->actingAs($this->reception)->from('http://andes.localhost/reservas')
            ->put("http://andes.localhost/reservas/{$reservation->id}/estado", ['status' => 'en_curso'])
            ->assertSessionHas('status');

        $this->assertSame('en_curso', $reservation->fresh()->status->value);
    }

    public function test_only_admin_can_manage_rooms(): void
    {
        $this->actingAs($this->reception)
            ->patch("http://andes.localhost/habitaciones/{$this->room->id}/mantenimiento")
            ->assertForbidden();

        $this->actingAs($this->admin)->from('http://andes.localhost/habitaciones')
            ->patch("http://andes.localhost/habitaciones/{$this->room->id}/mantenimiento")
            ->assertSessionHas('status');

        $this->assertFalse($this->room->fresh()->is_active);
    }

    public function test_admin_can_add_a_room_type_and_a_room(): void
    {
        $this->actingAs($this->admin)->from('http://andes.localhost/habitaciones')
            ->post('http://andes.localhost/habitaciones/tipos', ['code' => 'JUN', 'name' => 'Junior Suite', 'capacity' => 3, 'nightly_rate' => 120])
            ->assertSessionHas('status');

        $type = RoomType::withoutGlobalScopes()->where('code', 'JUN')->firstOrFail();
        $this->assertSame($this->andes->id, $type->tenant_id);

        $this->actingAs($this->admin)->from('http://andes.localhost/habitaciones')
            ->post("http://andes.localhost/habitaciones/tipos/{$type->id}/habitaciones", ['number' => '402'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('rooms', ['number' => '402', 'room_type_id' => $type->id, 'tenant_id' => $this->andes->id]);
    }

    public function test_release_button_only_expires_reservations_of_the_current_hotel(): void
    {
        $andesPending = $this->book($this->guest);

        $pacificoType = $this->pacifico->roomTypes()->create(['code' => 'EST', 'name' => 'Estándar', 'capacity' => 2, 'nightly_rate' => 60]);
        $this->pacifico->rooms()->create(['room_type_id' => $pacificoType->id, 'number' => '10']);
        app(TenantManager::class)->setTenant($this->pacifico);
        $pacificoPending = app(ReservationService::class)->placeReservation(
            $this->user($this->pacifico, 'huesped', 'lucia@pacifico.test'),
            today()->addDays(2)->toDateString(), today()->addDays(3)->toDateString(),
            [['room_type_id' => $pacificoType->id, 'quantity' => 1]], 1,
        )['reservation'];
        $this->app->forgetInstance(TenantManager::class);

        $this->travel(31)->minutes();

        $this->actingAs($this->reception)->from('http://andes.localhost/reservas')
            ->post('http://andes.localhost/reservas/liberar-vencidas')
            ->assertSessionHas('status');

        $this->assertSame('cancelada', $andesPending->fresh()->status->value);
        $this->assertSame('pendiente', Reservation::withoutGlobalScopes()->find($pacificoPending->id)->status->value);
    }

    public function test_guests_cannot_use_the_release_button(): void
    {
        $this->actingAs($this->guest)
            ->post('http://andes.localhost/reservas/liberar-vencidas')
            ->assertForbidden();
    }
}
