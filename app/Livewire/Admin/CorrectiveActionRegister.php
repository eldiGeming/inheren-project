<?php

namespace App\Livewire\Admin;

use App\Enums\CarProgress;
use App\Enums\CheckResult;
use App\Models\Audit;
use App\Models\AuditCompany;
use App\Models\ChecklistItem;
use App\Support\AuditReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin register of every CAR, grouped per company (PT), with read and delete.
 * Deleting a CAR follows the reference prototype: the CAR is removed and the finding is marked "Sesuai".
 */
#[Title('CAR')]
class CorrectiveActionRegister extends Component
{
    /**
     * Follow-up filters, keyed by their URL value. The dashboard figures link here with one of them.
     */
    public const STATUS_FILTERS = [
        'terbuka' => 'Terbuka',
        'lewat-target' => 'Lewat target',
        'selesai' => 'Selesai',
    ];

    #[Url(as: 'pt', except: null)]
    public ?int $companyId = null;

    #[Url(as: 'status', except: null)]
    public ?string $status = null;

    public bool $showDetail = false;

    public ?int $viewingItemId = null;

    /**
     * "Semua status" sends an empty string; keep it out of the URL.
     */
    public function updatedStatus(): void
    {
        $this->status = isset(self::STATUS_FILTERS[$this->status ?? '']) ? $this->status : null;
    }

    public function view(int $itemId): void
    {
        $this->viewingItemId = $itemId;
        $this->showDetail = true;
    }

    public function deleteCorrectiveAction(int $itemId): void
    {
        $item = ChecklistItem::query()->with(['department.audit', 'correctiveAction'])->findOrFail($itemId);
        $this->authorize('deleteCorrectiveAction', $item->department->audit);

        $item->correctiveAction?->delete();
        $item->update(['result' => CheckResult::Sesuai, 'severity' => null]);
        $item->department->audit->touch();

        $this->showDetail = false;
        $this->dispatch('toast', message: 'CAR dihapus dan temuan ditandai Sesuai.', type: 'info');
    }

    public function render(): View
    {
        $audits = Audit::query()
            ->with('company')
            ->when($this->companyId, fn (Builder $query) => $query->where('company_id', $this->companyId))
            ->whereHas('items', fn (Builder $query) => $query
                ->where('result', CheckResult::TidakSesuai)
                ->whereNotNull('question')->where('question', '<>', ''))
            ->orderByDesc('audit_date')
            ->orderByDesc('id')
            ->get();

        $status = isset(self::STATUS_FILTERS[$this->status ?? '']) ? $this->status : null;
        $today = Carbon::today();

        $groups = $audits
            ->map(fn (Audit $audit): array => [
                'audit' => $audit,
                'findings' => (new AuditReport($audit))->findings()
                    ->filter(fn (array $finding): bool => $this->matchesStatus($finding, $status, $today))
                    ->values(),
            ])
            ->filter(fn (array $entry): bool => $entry['findings']->isNotEmpty())
            ->groupBy(fn (array $entry): int => $entry['audit']->company_id);

        $viewing = $this->viewingItemId === null ? null : $groups->flatten(1)
            ->flatMap(fn (array $entry) => $entry['findings']->map(fn (array $finding): array => [...$finding, 'audit' => $entry['audit']]))
            ->first(fn (array $finding): bool => $finding['item']->id === $this->viewingItemId);

        return view('livewire.admin.corrective-action-register', [
            'groups' => $groups,
            'companies' => AuditCompany::query()->whereHas('audits')->orderBy('name')->get(['id', 'name']),
            'viewing' => $viewing,
            'statusLabel' => $status === null ? null : self::STATUS_FILTERS[$status],
        ]);
    }

    /**
     * Same follow-up states as the dashboard figures (CarProgress), so a figure and its list always agree.
     *
     * @param  array<string, mixed>  $finding
     */
    private function matchesStatus(array $finding, ?string $status, Carbon $today): bool
    {
        if ($status === null) {
            return true;
        }

        $progress = CarProgress::of($finding['action'], $today);

        return match ($status) {
            'terbuka' => $progress !== CarProgress::Closed,
            'lewat-target' => $progress === CarProgress::Overdue,
            'selesai' => $progress === CarProgress::Closed,
        };
    }
}
