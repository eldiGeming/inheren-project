<?php

namespace App\Livewire\Audits;

use App\Models\AuditCompany;
use App\Models\AuditDepartment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Step 1: audit identity, client logo and the department / auditee / auditor schedule.
 */
#[Title('Identitas Audit')]
class Identity extends AuditStep
{
    use WithFileUploads;

    public string $companyName = '';

    public string $auditNumber = '';

    public string $auditDate = '';

    public string $objective = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    /**
     * Auditee and auditor rows keyed by department id (shown in two cards, one row per department).
     *
     * @var array<int, array<string, string>>
     */
    public array $departments = [];

    /**
     * Validation rule and error label of every editable department field.
     *
     * @var array<string, array{0: list<string>, 1: string}>
     */
    private const DEPARTMENT_FIELDS = [
        'name' => [['nullable', 'string', 'max:255'], 'departemen'],
        'auditee' => [['nullable', 'string', 'max:255'], 'nama auditee'],
        'auditee_position' => [['nullable', 'string', 'max:255'], 'jabatan'],
        'auditee_date' => [['nullable', 'date'], 'tanggal'],
        'auditee_time' => [['nullable', 'date_format:H:i,H:i:s'], 'jam'],
        'auditor' => [['nullable', 'string', 'max:255'], 'nama auditor'],
        'auditor_position' => [['nullable', 'string', 'max:255'], 'jabatan'],
        'auditor_date' => [['nullable', 'date'], 'tanggal'],
        'auditor_time' => [['nullable', 'date_format:H:i,H:i:s'], 'jam'],
    ];

    protected function mountStep(): void
    {
        $this->companyName = $this->audit->company->name;
        $this->auditNumber = (string) $this->audit->audit_number;
        $this->auditDate = $this->audit->audit_date?->format('Y-m-d') ?? '';
        $this->objective = (string) $this->audit->objective;

        $this->departments = $this->orderedDepartments()
            ->mapWithKeys(fn (AuditDepartment $department): array => [$department->id => $this->departmentState($department)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function departmentState(AuditDepartment $department): array
    {
        $state = ['name' => $department->name];

        foreach (AuditDepartment::ROLES as $role) {
            $state[$role] = (string) $department->{$role};
            $state["{$role}_position"] = (string) $department->{"{$role}_position"};
            $state["{$role}_date"] = $department->{"{$role}_date"}?->format('Y-m-d') ?? '';
            $state["{$role}_time"] = $department->timeOf($role);
        }

        return $state;
    }

    public function updatedCompanyName(): void
    {
        $this->authorizeEdit();
        $this->validateOnly('companyName', ['companyName' => ['required', 'string', 'max:255']], attributes: ['companyName' => 'nama client/PT']);

        $this->audit->moveToCompany($this->companyName);
        $this->audit->refresh();
        $this->touchAudit();
    }

    public function updatedAuditNumber(): void
    {
        $this->saveAuditField('auditNumber', 'audit_number', ['nullable', 'string', 'max:100'], 'no. audit');
    }

    public function updatedAuditDate(): void
    {
        $this->saveAuditField('auditDate', 'audit_date', ['nullable', 'date'], 'tanggal audit');
    }

    public function updatedObjective(): void
    {
        $this->saveAuditField('objective', 'objective', ['nullable', 'string', 'max:5000'], 'tujuan audit');
    }

    /**
     * @param  list<mixed>  $rules
     */
    private function saveAuditField(string $property, string $column, array $rules, string $label): void
    {
        $this->authorizeEdit();
        $this->validateOnly($property, [$property => $rules], attributes: [$property => $label]);

        $value = trim((string) $this->{$property});
        $this->audit->update([$column => $value === '' ? null : $value]);
        $this->touchAudit();
    }

    public function updatedLogo(): void
    {
        $this->authorizeEdit();
        $this->validate(
            ['logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']],
            attributes: ['logo' => 'logo'],
        );

        /** @var AuditCompany $company */
        $company = $this->audit->company;
        $company->deleteLogoFile();
        $company->update(['logo_path' => $this->logo->store('logos', 'audit')]);

        $this->logo = null;
        $this->touchAudit();
        $this->toast('Logo client diperbarui.');
    }

    public function removeLogo(): void
    {
        $this->authorizeEdit();

        $company = $this->audit->company;
        $company->deleteLogoFile();
        $company->update(['logo_path' => null]);
        $this->touchAudit();
        $this->toast('Logo client dihapus.', 'info');
    }

    /**
     * Livewire hook: persists one auditee / auditor cell ("departments.{id}.{field}").
     */
    public function updatedDepartments(mixed $value, string $key): void
    {
        $this->authorizeEdit();

        [$id, $field] = array_pad(explode('.', $key, 2), 2, null);

        if (! isset(self::DEPARTMENT_FIELDS[$field])) {
            return;
        }

        $department = $this->findDepartment((int) $id);
        [$rules, $label] = self::DEPARTMENT_FIELDS[$field];

        Validator::make(
            ['departments' => [$department->id => [$field => $value]]],
            ["departments.{$department->id}.{$field}" => $rules],
            attributes: ["departments.{$department->id}.{$field}" => $label],
        )->validate();

        $value = trim((string) $value);
        $department->update([$field => $field === 'name' ? $value : ($value === '' ? null : $value)]);
        $this->touchAudit();
    }

    public function addDepartment(): void
    {
        $this->authorizeEdit();

        $department = $this->audit->departments()->create([
            'position' => (int) AuditDepartment::query()->whereBelongsTo($this->audit)->max('position') + 1,
            'name' => '',
            'auditor' => auth()->user()->name,
            'auditee_date' => $this->audit->audit_date,
            'auditor_date' => $this->audit->audit_date,
            'criteria' => [''],
        ]);

        $this->departments[$department->id] = $this->departmentState($department);
        $this->touchAudit();
    }

    public function removeDepartment(int $departmentId): void
    {
        $this->authorizeEdit();

        $department = $this->findDepartment($departmentId);
        $name = $department->displayName();
        $department->delete();

        unset($this->departments[$departmentId]);
        $this->touchAudit();
        $this->toast("Departemen \"{$name}\" dihapus.", 'info');
    }

    /**
     * @return Collection<int, AuditDepartment>
     */
    private function orderedDepartments()
    {
        return AuditDepartment::query()
            ->whereBelongsTo($this->audit)
            ->withCount('items')
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.audits.identity', [
            'departmentRows' => $this->orderedDepartments(),
            'companySuggestions' => AuditCompany::suggestionsFor(auth()->user()),
        ]);
    }
}
