<?php

namespace App\Livewire\Registration;

use App\Models\Patient;
use Livewire\Component;
use Livewire\WithPagination;

class PatientList extends Component
{
    use WithPagination;

    public string $search = '';

    public function boot()
    {
        abort_unless(
            auth()->check() &&
            auth()->user()->role === 'registration',
            403
        );
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function clearSearch()
    {
        $this->reset('search');
        $this->resetPage();
    }

    public function render()
    {
        $search = trim($this->search);

        $patients = Patient::query()

            ->when($search !== '', function ($query) use ($search) {

                $query->where(function ($q) use ($search) {

                    $q->where('national_id', 'like', "%{$search}%")
                      ->orWhere('full_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");

                });

            })

            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.registration.patient-list', [
            'patients' => $patients,
            'totalPatients' => Patient::count(),
        ]);
    }
}