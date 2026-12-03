<?php

namespace Tests\Feature;

use App\Livewire\Registration\PatientList;
use App\Livewire\Registration\PatientSearch;
use App\Models\Patient;
use App\Models\ScreeningRequest;
use App\Models\User;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffWebWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StaffSeeder::class);
    }

    private function staff(string $role): void
    {
        $this->actingAs(User::where('role', $role)->firstOrFail(), 'web');
    }

    private function patientData(): array
    {
        return ['national_id'=>'900000011','full_name'=>'محمد أحمد علي حسن','date_of_birth'=>'2000-05-15','gender'=>'male','phone'=>'0590000000','governorate'=>'Gaza','address'=>'Synthetic test address'];
    }

    public function test_livewire_registration_search_and_duplicate_protection(): void
    {
        $this->staff('registration');
        $component = Livewire::test(PatientSearch::class)->call('openNewPatient');
        foreach ($this->patientData() as $key=>$value) $component->set('newPatient.'.$key, $value);
        $component->call('savePatient')->assertHasNoErrors()->assertSet('patientCreated', true)->assertSee('تم تسجيل المراجع بنجاح');
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseHas('audit_logs', ['action'=>'patient_created']);
        $component->call('openNewPatient')->assertHasErrors(['newPatient.national_id']);
        $component->set('newPatient.national_id','900000099')->assertHasNoErrors(['newPatient.national_id']);
        $component->set('newPatient.national_id','900000011')->assertHasErrors(['newPatient.national_id']);
        $component->call('useExistingPatient')->assertSet('searched',true)->assertSee('محمد أحمد علي حسن');
        Livewire::test(PatientList::class)->set('search','900000011')->assertSee('محمد أحمد علي حسن');
        $this->get(route('registration.patients'))->assertOk();
        $this->get(route('dashboard',['patient'=>Patient::firstOrFail()->id]))->assertOk();
        $this->assertDatabaseCount('patients', 1);
    }

    public function test_web_workflow_permissions_and_printing(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->staff('registration');
        $patient = Patient::create($this->patientData());
        $this->post(route('staff.request.create'), ['patient_id'=>$patient->id])->assertRedirect();
        $screening = ScreeningRequest::firstOrFail();
        $id = $screening->id;
        $detail = route('staff.requests.show', $id);
        $this->assertSame('pending_payment', $screening->status);
        $this->get($detail)->assertOk();
        $this->get(route('registration.print',$id))->assertStatus(409);
        $this->post(route('staff.payment.confirm',$id), ['proof_checked'=>1])->assertForbidden();
        $this->from($detail)->post(route('staff.request.approve',$id))->assertRedirect($detail)->assertSessionHas('error');
        $this->staff('finance');
        $this->get(route('registration.patients'))->assertForbidden();
        $this->get(route('finance.pending'))->assertOk();
        $this->from($detail)->post(route('staff.payment.confirm',$id))->assertSessionHasErrors('proof_checked');
        $this->post(route('staff.payment.confirm',$id), ['proof_checked'=>1])->assertRedirect($detail);
        $this->assertDatabaseCount('payments',1);
        $this->from($detail)->post(route('staff.payment.confirm',$id), ['proof_checked'=>1])->assertSessionHas('error');
        $this->staff('registration');
        $this->get(route('registration.paid'))->assertOk();
        $this->post(route('staff.request.approve',$id))->assertRedirect($detail);
        $this->get(route('registration.print',$id))->assertOk()->assertSee($screening->request_number);
        $this->post(route('staff.request.hold',$id),['hold_reason'=>'Test'])->assertRedirect($detail);
        $this->post(route('staff.request.resume',$id))->assertRedirect($detail);
        $this->staff('laboratory');
        $this->get(route('laboratory.incoming'))->assertOk();
        $this->post(route('staff.lab.accept',$id))->assertRedirect($detail);
        $this->get($detail)->assertOk();
        $this->get(route('laboratory.print',$id))->assertStatus(409);
        $this->post(route('staff.lab.sample',$id),['notes'=>'Synthetic sample'])->assertRedirect($detail);
        $this->post(route('staff.lab.results',$id),['results'=>[['test_item'=>'Thalassemia','result'=>'negative']]])->assertRedirect($detail);
        $this->get($detail)->assertOk()->assertSee('سلبي');
        $this->post(route('staff.lab.finalize',$id))->assertRedirect($detail);
        $this->get(route('laboratory.ready'))->assertOk();
        $this->post(route('staff.lab.issue',$id))->assertRedirect($detail);
        $this->get(route('laboratory.print',$id))->assertOk()->assertSee('سلبي');
        $this->assertSame('completed',$screening->fresh()->status);
        $this->staff('management');
        $this->get(route('management.overview'))->assertOk();
        $this->get(route('management.requests'))->assertOk();
        $this->get(route('management.audit',['request_id'=>$id]))->assertOk();
        $this->get(route('laboratory.print',$id))->assertForbidden();
        $this->post(route('staff.lab.issue',$id))->assertForbidden();
        $this->assertDatabaseHas('audit_logs',['action'=>'report_issued','screening_request_id'=>$id]);
    }
}
