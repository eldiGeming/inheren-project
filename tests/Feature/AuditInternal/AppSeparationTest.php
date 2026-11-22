<?php

namespace Tests\Feature\AuditInternal;

use App\Models\AuditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The certification app and the internal audit module share one install, one session and one database,
 * but not their accounts: each login only opens its own pages.
 */
class AppSeparationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_certification_app_still_owns_the_site_root_and_its_login(): void
    {
        $this->get('/')->assertOk();
        $this->assertSame(url('/login'), route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    #[Test]
    public function a_certification_login_does_not_open_the_audit_module(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->get(route('audit.audits.index'))
            ->assertRedirect(route('audit.login'));
    }

    #[Test]
    public function an_audit_login_does_not_open_the_certification_admin(): void
    {
        $this->actingAs(AuditUser::factory()->admin()->create(), 'audit');

        // actingAs() also makes "audit" the default guard for the rest of the test; a real request
        // to a certification page starts with the configured default, "web".
        Auth::shouldUse('web');

        $this->get(route('certification.index'))->assertRedirect(route('login'));
        $this->assertAuthenticated('audit');
    }

    #[Test]
    public function a_guest_who_opened_an_audit_page_still_lands_in_the_certification_app_after_its_login(): void
    {
        $user = User::factory()->create();

        $this->get(route('audit.audits.index'))->assertRedirect(route('audit.login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('company.index'));
    }

    #[Test]
    public function logging_out_of_the_audit_module_keeps_the_certification_login(): void
    {
        $this->actingAs($user = User::factory()->create(), 'web');
        $this->actingAs(AuditUser::factory()->create(), 'audit');

        $this->post(route('audit.logout'))->assertRedirect(route('audit.login'));

        $this->assertGuest('audit');
        $this->assertAuthenticatedAs($user, 'web');
    }

    #[Test]
    public function a_logged_in_auditor_opening_the_audit_login_goes_to_the_audit_home(): void
    {
        $this->actingAs(AuditUser::factory()->create(), 'audit')
            ->get(route('audit.login'))
            ->assertRedirect(route('audit.home'));
    }

    #[Test]
    public function the_audit_module_runs_in_indonesian_and_jakarta_time_whatever_the_app_settings(): void
    {
        config(['app.locale' => 'en', 'app.timezone' => 'UTC']);

        $this->get(route('audit.login'))->assertOk();

        $this->assertSame('id', app()->getLocale());
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }
}
