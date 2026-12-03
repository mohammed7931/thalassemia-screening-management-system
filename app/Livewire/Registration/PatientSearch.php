<?php

namespace App\Livewire\Registration;

use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientSearch extends Component
{
    public string $nationalId = '';
    #[Locked] public ?int $patientId = null;
    #[Locked] public bool $searched = false;
    #[Locked] public bool $patientCreated = false;
    public bool $showNewPatient = false;
    public array $newPatient = ['national_id'=>'','full_name'=>'','date_of_birth'=>'','gender'=>'','phone'=>'','governorate'=>'','address'=>''];

    public function boot(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'registration', 403);
    }

    public function mount(): void
    {
        $id = request()->query('patient');
        if ($id === null) return;
        abort_unless(is_string($id) && ctype_digit($id), 404);
        $this->selectPatient(Patient::findOrFail($id));
    }

    private function selectPatient(Patient $patient): void
    {
        $this->patientId = $patient->id;
        $this->nationalId = $patient->national_id;
        $this->searched = true;
    }

    public function search(): void
    {
        $this->closeNewPatient();
        $this->reset(['patientId','searched','patientCreated']);
        $this->validate(['nationalId'=>'required|digits:9'], ['nationalId.required'=>'يرجى إدخال رقم الهوية.','nationalId.digits'=>'رقم الهوية يجب أن يتكون من 9 أرقام.']);
        $patient = Patient::where('national_id', $this->nationalId)->first();
        if ($patient) $this->selectPatient($patient);
        $this->searched = true;
    }

    public function clearSearch(): void
    {
        $this->closeNewPatient();
        $this->reset(['nationalId','patientId','searched','patientCreated']);
    }

    public function openNewPatient(): void
    {
        $this->reset(['newPatient','patientCreated']);
        $this->resetValidation();
        if (preg_match('/^[0-9]{9}$/D', $this->nationalId)) $this->newPatient['national_id'] = $this->nationalId;
        $this->showNewPatient = true;
        $this->updatedNewPatientNationalId($this->newPatient['national_id']);
    }

    public function closeNewPatient(): void
    {
        $this->showNewPatient = false;
        $this->reset('newPatient');
        $this->resetValidation();
    }

    public function updatedNewPatientNationalId($value): void
    {
        $this->resetValidation('newPatient.national_id');
        if (is_string($value) && preg_match('/^[0-9]{9}$/D', $value) && Patient::where('national_id', $value)->exists()) {
            $this->addError('newPatient.national_id', 'هذا المراجع مسجل مسبقاً في النظام. يرجى البحث عنه.');
        }
    }

    public function useExistingPatient(): void
    {
        $this->nationalId = is_string($this->newPatient['national_id'] ?? null) ? $this->newPatient['national_id'] : '';
        $this->search();
    }

    public function savePatient(PatientService $service): void
    {
        $this->patientCreated = false;
        $rules = [];
        foreach (PatientService::rules() as $field => $rule) $rules["newPatient.$field"] = $rule;
        $validated = $this->validate($rules, [
            'newPatient.national_id.unique'=>'هذا المراجع مسجل مسبقاً في النظام.',
            'newPatient.national_id.digits'=>'رقم الهوية يجب أن يتكون من 9 أرقام.',
            'newPatient.full_name.regex'=>'يرجى إدخال الاسم الرباعي باللغة العربية.',
            'newPatient.phone.digits'=>'رقم الهاتف يجب أن يتكون من 10 أرقام.',
            'newPatient.date_of_birth.date_format'=>'يرجى إدخال تاريخ ميلاد صحيح.',
            'newPatient.date_of_birth.before_or_equal'=>'تاريخ الميلاد لا يمكن أن يكون مستقبلياً.',
            'newPatient.*.required'=>'هذا الحقل مطلوب.',
            'newPatient.*.max'=>'القيمة أطول من الحد المسموح.',
            'newPatient.gender.in'=>'يرجى اختيار الجنس.',
        ]);
        try {
            $patient = $service->create($validated['newPatient'], auth()->id());
        } catch (UniqueConstraintViolationException $exception) {
            if (!Patient::where('national_id', $validated['newPatient']['national_id'])->exists()) throw $exception;
            $this->addError('newPatient.national_id','هذا المراجع مسجل مسبقاً في النظام.');
            return;
        }
        $this->selectPatient($patient);
        $this->closeNewPatient();
        $this->patientCreated = true;
    }

    public function render()
    {
        $patient = $this->patientId ? Patient::find($this->patientId) : null;
        $requests = $patient ? $patient->screeningRequests()->latest('id')->limit(10)->get() : collect();
        return view('livewire.registration.patient-search', compact('patient','requests'));
    }
}
