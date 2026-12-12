<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\ScreeningRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeExemptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_fee_exemption_permissions_accounting_and_workflow(): void
    {
        $registration = User::factory()->create(['role'=>'registration']);
        $finance = User::factory()->create(['role'=>'finance']);
        $management = User::factory()->create(['role'=>'management']);
        $lab = User::factory()->create(['role'=>'laboratory']);
        $patient = Patient::create(['national_id'=>'900000021','full_name'=>'محمد أحمد علي حسن','date_of_birth'=>'2000-05-15','gender'=>'male','phone'=>'0590000000','governorate'=>'Gaza','address'=>'Synthetic test']);
        $this->actingAs($registration)->post(route('staff.request.create'), ['patient_id'=>$patient->id])->assertRedirect();
        $screening = ScreeningRequest::firstOrFail();
        $id = $screening->id;
        $detail = route('staff.requests.show', $id);
        $url = route('staff.payment.exempt', $id);
        $reason = ['exemption_percent'=>100,'exemption_reason'=>'Synthetic approved exemption'];
        foreach ([$registration,$management,$lab] as $staff) {
            $this->actingAs($staff)->post($url,$reason)->assertForbidden();
        }
        $this->actingAs($finance)->get($detail)->assertOk()->assertSee('إعفاء من الرسوم');
        $this->from($detail)->post($url,[])->assertSessionHasErrors('exemption_reason');
        $this->from($detail)->post($url,['exemption_reason'=>str_repeat('x',501)])->assertSessionHasErrors('exemption_reason');
        $this->assertDatabaseCount('payments',0);
        $this->post($url,$reason+['amount'=>20])->assertRedirect($detail);
        $this->assertDatabaseHas('payments', ['screening_request_id' => $id,'amount' => 0,'payment_method' => 'fee_exemption','confirmed_by' => $finance->id,]);
        $this->assertDatabaseHas('screening_requests', [ 'id' => $id,'exemption_reason' => $reason['exemption_reason'],]);
        $this->assertDatabaseHas('audit_logs',['screening_request_id'=>$id,'action'=>'fee_exempted','user_id'=>$finance->id]);
        $this->assertSame('payment_confirmed',$screening->fresh()->status);
        $this->assertSame('20.00',$screening->fresh()->fee);
        $this->from($detail)->post($url,$reason)->assertSessionHas('error');
        $this->from($detail)->post(route('staff.payment.confirm',$id),['proof_checked'=>1])->assertSessionHas('error');
        $this->assertDatabaseCount('payments',1);
        $this->get(route('finance.history'))->assertOk()->assertSee('إعفاء 100%');
        $this->get($detail)->assertOk()->assertSee($reason['exemption_reason']);
        $this->actingAs($registration)->get(route('registration.paid'))->assertOk()->assertSee($screening->request_number)->assertSee('إعفاء 100%');
        $this->get($detail)->assertOk()->assertDontSee($reason['exemption_reason']);
        $this->post(route('staff.request.approve',$id))->assertRedirect($detail);
        $this->get(route('registration.print',$id))->assertOk()->assertSee('0.00 شيكل');
        $this->actingAs($lab)->post(route('staff.lab.accept',$id))->assertRedirect($detail);
        $this->actingAs($registration)->post(route('staff.request.create'), ['patient_id'=>$patient->id])->assertRedirect();
        $paid = ScreeningRequest::latest('id')->firstOrFail();
        $this->actingAs($finance)->post(route('staff.payment.confirm',$paid->id),['proof_checked'=>1])->assertRedirect();
        $this->from(route('staff.requests.show',$paid->id))->post(route('staff.payment.exempt',$paid->id),$reason)->assertSessionHas('error');
        $this->assertDatabaseCount('payments',2);
        $this->actingAs($management)->get(route('management.overview'))->assertOk()->assertViewHas('statistics', fn ($stats) => $stats['total_collected_fees']==='20.00' && $stats['exempted_requests']===1 && $stats['total_exempted_fees']==='20.00');
    }
    public function test_partial_exemptions_require_remaining_payment(): void
    {
        $registration = User::factory()->create(['role'=>'registration']);
        $finance = User::factory()->create(['role'=>'finance']);
        $management = User::factory()->create(['role'=>'management']);
        $patient = Patient::create(['national_id'=>'900000022','full_name'=>'محمد أحمد علي حسن','date_of_birth'=>'2000-05-15','gender'=>'male','phone'=>'0590000000','governorate'=>'Gaza','address'=>'Synthetic test']);
        foreach ([25=>15,50=>10,75=>5] as $percent=>$due) {
            $this->actingAs($registration)->post(route('staff.request.create'), ['patient_id'=>$patient->id])->assertRedirect();
            $screening = ScreeningRequest::latest('id')->firstOrFail();
            $id = $screening->id;
            $detail = route('staff.requests.show',$id);
            $url = route('staff.payment.exempt',$id);
            $payload = ['exemption_percent'=>$percent,'exemption_reason'=>'Synthetic partial exemption'];
            $this->actingAs($finance)->from($detail)->post($url,array_replace($payload,['exemption_percent'=>30]))->assertSessionHasErrors('exemption_percent');
            $this->post($url,$payload)->assertRedirect($detail);
            $this->assertSame('pending_payment',$screening->fresh()->status);
            $this->assertSame(number_format($due,2,'.',''),$screening->fresh()->amountDue());
            $this->assertDatabaseMissing('payments',['screening_request_id'=>$id]);
            $this->from($detail)->post($url,$payload)->assertSessionHas('error');
            $this->actingAs($registration)->from($detail)->post(route('staff.request.approve',$id))->assertSessionHas('error');
            $this->actingAs($finance)->from($detail)->post(route('staff.payment.confirm',$id),['proof_checked'=>1,'expected_amount'=>20])->assertSessionHas('error');
            $this->from($detail)->post(route('staff.payment.confirm',$id),['proof_checked'=>1])->assertSessionHas('error');
            $this->post(route('staff.payment.confirm',$id),['proof_checked'=>1,'expected_amount'=>$due])->assertRedirect($detail);
            $this->assertDatabaseHas('payments',['screening_request_id'=>$id,'amount'=>$due,'payment_method'=>'bank_transfer']);
            $this->assertSame('payment_confirmed',$screening->fresh()->status);
        }
        $this->actingAs($management)->get(route('management.overview'))->assertOk()->assertViewHas('statistics',fn ($stats)=>$stats['total_collected_fees']==='30.00' && $stats['exempted_requests']===3 && $stats['total_exempted_fees']==='30.00');
    }
}
