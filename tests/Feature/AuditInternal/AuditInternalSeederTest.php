<?php

namespace Tests\Feature\AuditInternal;

use App\Enums\UserRole;
use App\Models\Audit;
use App\Models\AuditUser;
use Database\Seeders\AuditInternalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AuditInternalSeederTest extends AuditInternalTestCase
{
    use RefreshDatabase;

    #[Test]
    public function local_seeding_creates_the_demo_accounts_and_sample_audits(): void
    {
        $this->seed(AuditInternalSeeder::class);

        $this->assertTrue(Hash::check('admin123', AuditUser::query()->where('username', 'admin')->sole()->password));
        $this->assertSame(UserRole::Auditor, AuditUser::query()->where('username', 'auditor')->sole()->role);
        $this->assertSame(2, Audit::query()->count());
    }

    #[Test]
    public function production_seeding_creates_only_an_admin_with_a_random_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', ['--class' => AuditInternalSeeder::class, '--force' => true])->assertSuccessful();

        $admin = AuditUser::query()->sole();
        $this->assertSame('admin', $admin->username);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertFalse(Hash::check('admin123', $admin->password));
        $this->assertSame(0, Audit::query()->count());
    }
}
