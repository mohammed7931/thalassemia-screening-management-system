<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScreeningWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StaffSeeder::class);
    }

    private function staff(string $role): User
    {
        $user = User::where('role', $role)->firstOrFail();
        Sanctum::actingAs($user);

        return $user;
    }

    private function patientPayload(): array
    {
        return [
            'national_id' => '900000001',
            'full_name' => 'محمد أحمد علي حسن',
            'date_of_birth' => '2000-05-15',
            'gender' => 'male',
            'phone' => '0590000000',
            'governorate' => 'Gaza',
            'address' => 'Synthetic test address',
        ];
    }

    private function createRequest(): int
    {
        $this->staff('registration');
        $patient = $this->postJson('/api/patients', $this->patientPayload())
            ->assertCreated()->json('patient.id');

        return $this->postJson('/api/requests', ['patient_id' => $patient])
            ->assertCreated()->assertJsonPath('request.status', 'pending_payment')->json('request.id');
    }

    private function acceptRequest(): int
    {
        $id = $this->createRequest();
        $this->staff('finance');
        $this->postJson("/api/requests/$id/confirm-payment")->assertCreated();
        $this->staff('registration');
        $this->postJson("/api/requests/$id/approve")->assertOk();
        $this->staff('laboratory');
        $this->postJson("/api/requests/$id/accept")->assertOk();

        return $id;
    }

    public function test_full_workflow_and_dashboard_and_audit(): void
    {
        $id = $this->createRequest();
        $this->getJson('/api/patients/900000001')->assertOk();
        $this->getJson('/api/patients/900000099')->assertNotFound();
        $this->getJson('/api/patients/1/requests')->assertOk()->assertJsonCount(1, 'requests');
        $this->getJson("/api/requests/$id")->assertOk()->assertJsonPath('request.id', $id);
        $this->postJson("/api/requests/$id/approve")->assertStatus(409);
        $this->staff('finance');
        $this->getJson('/api/finance/pending-payments')->assertOk()->assertJsonPath('total', 1);
        $this->postJson("/api/requests/$id/confirm-payment")->assertCreated()->assertJsonPath('payment.amount', '20.00');
        $this->postJson("/api/requests/$id/confirm-payment")->assertStatus(409);
        $this->assertDatabaseCount('payments', 1);
        $this->staff('registration');
        $this->getJson('/api/registration/paid-requests')->assertOk()->assertJsonPath('total', 1);
        $this->postJson("/api/requests/$id/approve")->assertOk()->assertJsonPath('request.status', 'approved');
        $this->postJson("/api/requests/$id/hold", ['hold_reason' => 'Test'])->assertOk()->assertJsonPath('request.status', 'on_hold');
        $this->postJson("/api/requests/$id/resume")->assertOk()->assertJsonPath('request.status', 'approved')->assertJsonPath('request.hold_reason', null);
        $lab = $this->staff('laboratory');
        $this->getJson('/api/laboratory/incoming-requests')->assertOk()->assertJsonPath('total', 1);
        $this->postJson("/api/requests/$id/accept")->assertOk()->assertJsonPath('request.status', 'lab_accepted');
        $this->getJson('/api/laboratory/accepted-requests')->assertOk()->assertJsonPath('default_test_item', 'Thalassemia');
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'negative']]])->assertStatus(409);
        $this->postJson("/api/requests/$id/collect-sample")->assertCreated();
        $this->postJson("/api/requests/$id/collect-sample")->assertStatus(409);
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'negative']]])
            ->assertOk()->assertJsonPath('results.0.test_item', 'Thalassemia');
        $this->postJson("/api/requests/$id/finalize-results")->assertOk()->assertJsonPath('request.status', 'results_ready');
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'positive']]])->assertStatus(409);
        $this->getJson('/api/laboratory/ready-reports')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/requests/$id/report")->assertStatus(409);
        $this->postJson("/api/requests/$id/issue-report")->assertOk()->assertJsonPath('request.status', 'completed');
        $this->getJson("/api/requests/$id/report")->assertOk()->assertJsonPath('report.results.0.result', 'negative');
        $this->postJson("/api/requests/$id/issue-report")->assertStatus(409);
        $this->getJson('/api/management/audit-logs')->assertForbidden();
        $this->staff('management');
        $this->getJson('/api/management/dashboard')->assertOk()
            ->assertJsonPath('statistics.total_requests', 1)
            ->assertJsonPath('statistics.total_collected_fees', '20.00')
            ->assertJsonPath('statistics.status_counts.completed', 1)
            ->assertJsonPath('statistics.negative_results', 1)
            ->assertJsonPath('statistics.positive_results', 0);
        $this->getJson('/api/management/requests?search=900000001&status=completed')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/management/audit-logs')->assertOk()->assertJsonPath('total', 11);
        $this->getJson("/api/management/audit-logs?request_id=$id&user_id={$lab->id}")
            ->assertOk()->assertJsonPath('total', 5)->assertJsonPath('data.0.action', 'report_issued');
        $this->assertDatabaseCount('audit_logs', 11);
    }

    public function test_invalid_patient_and_duplicate_id_are_rejected(): void
    {
        $this->staff('registration');
        $this->postJson('/api/patients', [])->assertUnprocessable()->assertJsonValidationErrors(['national_id', 'full_name']);
        $this->postJson('/api/patients', [...$this->patientPayload(), 'date_of_birth' => '2999-01-01'])->assertUnprocessable();
        $this->postJson('/api/patients', $this->patientPayload())->assertCreated();
        $this->postJson('/api/patients', $this->patientPayload())->assertUnprocessable()->assertJsonValidationErrors('national_id');
        $this->assertDatabaseCount('patients', 1);
    }

    public function test_invalid_results_and_incomplete_draft_are_rejected(): void
    {
        $id = $this->acceptRequest();
        $this->postJson("/api/requests/$id/collect-sample")->assertCreated();
        $this->postJson("/api/requests/$id/results", ['results' => [['test_item' => 'Unknown', 'result' => 'positive']]])->assertUnprocessable();
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'invalid']]])->assertUnprocessable();
        $this->postJson("/api/requests/$id/finalize-results")->assertStatus(409);
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => null]]])->assertOk();
        $this->postJson("/api/requests/$id/finalize-results")->assertStatus(409);
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'positive']]])->assertOk();
        $this->assertDatabaseCount('lab_results', 1);
        $this->postJson("/api/requests/$id/finalize-results")->assertOk();
    }

    public function test_multiple_configured_items_require_explicit_names(): void
    {
        config(['laboratory.test_items' => ['Thalassemia', 'Example item']]);
        $id = $this->acceptRequest();
        $this->postJson("/api/requests/$id/collect-sample")->assertCreated();
        $this->postJson("/api/requests/$id/results", ['results' => [['result' => 'positive']]])->assertUnprocessable();
        $this->postJson("/api/requests/$id/results", ['results' => [
            ['test_item' => 'Thalassemia', 'result' => 'negative'],
            ['test_item' => 'Thalassemia', 'result' => 'positive'],
        ]])->assertUnprocessable();
        $this->postJson("/api/requests/$id/results", ['results' => [
            ['test_item' => 'Thalassemia', 'result' => 'negative'],
            ['test_item' => 'Example item', 'result' => 'positive'],
        ]])->assertOk()->assertJsonCount(2, 'results');
    }

    public function test_role_permissions_and_date_filters(): void
    {
        $this->getJson('/api/management/requests')->assertUnauthorized();
        $this->get('/api/management/requests')->assertUnauthorized()->assertJsonStructure(['message']);
        $id = $this->createRequest();
        $this->postJson("/api/requests/$id/confirm-payment")->assertForbidden();
        $this->staff('management');
        $this->postJson("/api/requests/$id/approve")->assertForbidden();
        $this->getJson('/api/management/requests?from=2026-12-02&to=2026-12-01')->assertUnprocessable();
        $this->getJson('/api/management/audit-logs?from=2999-01-01')->assertOk()->assertJsonPath('total', 0);
        $this->getJson('/api/management/dashboard?from=2999-01-01')->assertOk()->assertJsonPath('statistics.total_requests', 0);
        $this->getJson('/api/management/audit-logs?user_id=0')->assertUnprocessable();
    }

    public function test_real_login_token_and_logout(): void
    {
        $this->postJson('/api/login', ['email' => 'finance@thalassemia.test', 'password' => 'incorrect'])->assertUnauthorized();
        $response = $this->postJson('/api/login', ['email' => 'finance@thalassemia.test', 'password' => 'Test@123456']);
        $response->assertOk()->assertJsonPath('user.role', 'finance');
        $this->assertArrayNotHasKey('password', $response->json('user'));
        $token = $response->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('role', 'finance');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }
}
