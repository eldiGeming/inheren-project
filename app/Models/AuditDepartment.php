<?php

namespace App\Models;

use Database\Factories\AuditDepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditDepartment extends Model
{
    /** @use HasFactory<AuditDepartmentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'audit_id', 'position', 'name',
        'auditee', 'auditee_position', 'auditee_date', 'auditee_time',
        'auditor', 'auditor_position', 'auditor_date', 'auditor_time',
        'criteria', 'recap_note',
    ];

    /**
     * The two people of a department, each shown in its own card on Identitas Audit.
     */
    public const ROLES = ['auditee', 'auditor'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'auditee_date' => 'date',
            'auditor_date' => 'date',
        ];
    }

    /**
     * The auditee's or auditor's time as "HH:MM" (the database stores "HH:MM:SS"), or an empty string.
     */
    public function timeOf(string $role): string
    {
        return substr((string) $this->{$role.'_time'}, 0, 5);
    }

    /**
     * @return BelongsTo<Audit, $this>
     */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(Audit::class);
    }

    /**
     * @return HasMany<ChecklistItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Criteria entries that are not blank.
     *
     * @return list<string>
     */
    public function criteriaList(): array
    {
        return array_values(array_filter(
            array_map(fn ($value): string => trim((string) $value), $this->criteria ?? []),
            fn (string $value): bool => $value !== '',
        ));
    }

    public function criteriaText(): string
    {
        return implode('; ', $this->criteriaList());
    }

    public function displayName(): string
    {
        return trim($this->name) !== '' ? $this->name : 'Departemen tanpa nama';
    }
}
