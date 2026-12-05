<?php

namespace Tests\Feature;

use App\Livewire\Registration\PatientList;
use App\Livewire\Registration\PatientSearch;
use App\Models\User;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_staff_pages(): void
    {
        foreach (['/dashboard', '/registration/patients', '/finance/pending', '/laboratory/incoming', '/management/overview'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_guest_cannot_access_protected_api(): void
    {
        foreach (['/api/user', '/api/patients/900000011', '/api/requests/1', '/api/management/dashboard', '/api/requests/1/report'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $this->postJson('/api/patients', [])->assertUnauthorized();
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_invalid_api_token_is_rejected(): void
    {
        $this->withToken('invalid-test-token')->getJson('/api/user')->assertUnauthorized();
    }

    public function test_guest_cannot_mount_patient_search(): void
    {
        Livewire::test(PatientSearch::class)->assertForbidden();
    }

    public function test_finance_cannot_mount_registration_components(): void
    {
        $this->seed(StaffSeeder::class);
        $this->actingAs(User::where('role', 'finance')->firstOrFail(), 'web');
        Livewire::test(PatientSearch::class)->assertForbidden();
        Livewire::test(PatientList::class)->assertForbidden();
    }

    public function test_locked_patient_id_cannot_be_changed_by_client(): void
    {
        $this->seed(StaffSeeder::class);
        $this->actingAs(User::where('role', 'registration')->firstOrFail(), 'web');
        $component = Livewire::test(PatientSearch::class)->assertSet('patientId', null);
        $this->withoutExceptionHandling();
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set('patientId', 123);
    }
}
