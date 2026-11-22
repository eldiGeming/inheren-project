<?php

namespace App\Models;

use Database\Factories\AuditCompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The client company of an audit (table audit_companies). Not the certification app's Company model,
 * which keeps its own `companies` table.
 */
class AuditCompany extends Model
{
    /** @use HasFactory<AuditCompanyFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'logo_path'];

    protected static function booted(): void
    {
        static::deleted(function (AuditCompany $company): void {
            $company->deleteLogoFile();
        });
    }

    public function deleteLogoFile(): void
    {
        if ($this->logo_path) {
            Storage::disk('audit')->delete($this->logo_path);
        }
    }

    /**
     * @return HasMany<Audit, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(Audit::class, 'company_id');
    }

    /**
     * Company names for the "client" autocomplete: only companies of audits the user may see.
     *
     * @return Collection<int, string>
     */
    public static function suggestionsFor(AuditUser $user): Collection
    {
        return static::query()
            ->whereHas('audits', fn ($query) => $query->visibleTo($user))
            ->orderBy('name')
            ->limit(200)
            ->pluck('name');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('audit')->url($this->logo_path) : null;
    }

    /**
     * Base64 data URI of the logo, used by the PDF renderer which cannot fetch URLs.
     */
    public function logoDataUri(): ?string
    {
        $disk = Storage::disk('audit');

        if (! $this->logo_path || ! $disk->exists($this->logo_path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($this->logo_path).';base64,'.base64_encode($disk->get($this->logo_path));
    }
}
