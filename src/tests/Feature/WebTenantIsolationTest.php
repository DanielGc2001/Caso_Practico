<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aislamiento en la parte web (hotel por subdominio + sesión).
 */
class WebTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $andes;
    private Tenant $pacifico;
    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->andes = Tenant::create(['name' => 'Hotel Andes', 'slug' => 'andes']);
        $this->pacifico = Tenant::create(['name' => 'Hotel Pacífico', 'slug' => 'pacifico']);
        $this->ana = User::create(['name' => 'Ana', 'email' => 'ana@andes.test', 'password' => 'password', 'tenant_id' => $this->andes->id, 'role' => 'admin']);
    }

    /**
     * Regresión: el route-model binding ({project}) debe resolverse con el
     * tenant ya fijado. Antes de ajustar la prioridad de middlewares, un
     * usuario del Andes podía editar un proyecto del Pacífico conociendo su id.
     */
    public function test_route_model_binding_is_scoped_to_the_subdomain_hotel(): void
    {
        $foreign = $this->pacifico->projects()->create(['name' => 'Secreto Pacífico', 'description' => 'x']);

        $this->actingAs($this->ana)
            ->patch("http://andes.localhost/projects/{$foreign->id}", ['name' => 'hackeado'])
            ->assertNotFound();

        $this->assertSame('Secreto Pacífico', Project::withoutGlobalScopes()->find($foreign->id)->name);
    }

    public function test_rooms_page_shows_only_this_hotels_room_types(): void
    {
        $type = $this->andes->roomTypes()->create(['code' => 'SUI', 'name' => 'Suite Andes', 'capacity' => 2, 'nightly_rate' => 150]);
        $this->andes->rooms()->create(['room_type_id' => $type->id, 'number' => '401']);
        $this->pacifico->roomTypes()->create(['code' => 'VMA', 'name' => 'Vista al mar', 'capacity' => 3, 'nightly_rate' => 95]);

        $this->actingAs($this->ana)
            ->get('http://andes.localhost/habitaciones')
            ->assertOk()
            ->assertSee('Suite Andes')
            ->assertDontSee('Vista al mar');
    }

    public function test_a_reservation_can_be_made_from_the_web(): void
    {
        $type = $this->andes->roomTypes()->create(['code' => 'SUI', 'name' => 'Suite', 'capacity' => 2, 'nightly_rate' => 150]);
        $this->andes->rooms()->create(['room_type_id' => $type->id, 'number' => '401']);
        $form = ['room_type_id' => $type->id, 'check_in' => today()->addDays(2)->toDateString(), 'check_out' => today()->addDays(4)->toDateString(), 'guests' => 2];

        $this->actingAs($this->ana)
            ->post('http://andes.localhost/reservas', $form + ['quantity' => 1])
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHas('status');

        // Segunda vez: la única suite ya está ocupada → mensaje de error en pantalla.
        $this->actingAs($this->ana)
            ->from('http://andes.localhost/habitaciones')
            ->post('http://andes.localhost/reservas', $form + ['quantity' => 1])
            ->assertSessionHasErrors('reservation');

        $this->assertDatabaseCount('reservations', 1);
    }
}
