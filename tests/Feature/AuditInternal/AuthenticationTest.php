<?php

namespace Tests\Feature\AuditInternal;

use App\Livewire\Auth\Login;
use App\Models\AuditUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;

class AuthenticationTest extends AuditInternalTestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/audit-internal')->assertRedirect(route('audit.login'));
        $this->get(route('audit.audits.index'))->assertRedirect(route('audit.login'));
    }

    #[Test]
    public function the_module_is_served_under_audit_internal(): void
    {
        $this->assertSame(url('/audit-internal/login'), route('audit.login'));
        $this->assertSame(url('/audit-internal/admin'), route('audit.admin.dashboard'));
        $this->get('/audit-internal/login')->assertOk()->assertSee('Audit Internal');
    }

    #[Test]
    public function an_auditor_logs_in_with_username_and_lands_on_the_audit_list(): void
    {
        $auditor = AuditUser::factory()->create(['username' => 'ziban']);

        Livewire::test(Login::class)
            ->set('login', 'ziban')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('audit.home'));

        // Only the audit guard is signed in, the certification app's "web" guard stays a guest.
        $this->assertAuthenticatedAs($auditor, 'audit');
        $this->assertGuest('web');
        $this->get(route('audit.home'))->assertRedirect(route('audit.audits.index'));
    }

    #[Test]
    public function login_returns_to_the_audit_page_that_was_requested(): void
    {
        AuditUser::factory()->admin()->create(['username' => 'ziban']);
        $this->get(route('audit.admin.cars'))->assertRedirect(route('audit.login'));
        $this->assertSame(route('audit.admin.cars'), session(Login::INTENDED_URL_KEY));
        $this->assertNull(session('url.intended'), 'url.intended belongs to the certification login');

        Livewire::test(Login::class)
            ->set('login', 'ziban')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('audit.admin.cars'));
    }

    #[Test]
    public function login_ignores_the_page_a_guest_wanted_in_the_certification_app(): void
    {
        AuditUser::factory()->create(['username' => 'ziban']);
        $this->get(route('certification.index'))->assertRedirect(route('login'));

        Livewire::test(Login::class)
            ->set('login', 'ziban')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('audit.home'));
    }

    #[Test]
    public function a_user_can_log_in_with_email(): void
    {
        $auditor = AuditUser::factory()->create(['email' => 'ziban@auditinternal.co.id']);

        Livewire::test(Login::class)
            ->set('login', 'ziban@auditinternal.co.id')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($auditor, 'audit');
    }

    #[Test]
    public function an_admin_lands_on_the_admin_dashboard(): void
    {
        $this->actingAs(AuditUser::factory()->admin()->create())
            ->get(route('audit.home'))
            ->assertRedirect(route('audit.admin.dashboard'));
    }

    #[Test]
    public function a_wrong_password_is_rejected(): void
    {
        AuditUser::factory()->create(['username' => 'ziban']);

        Livewire::test(Login::class)
            ->set('login', 'ziban')
            ->set('password', 'salah-sekali')
            ->call('authenticate')
            ->assertHasErrors('login');

        $this->assertGuest('audit');
    }

    #[Test]
    public function an_inactive_account_cannot_log_in(): void
    {
        AuditUser::factory()->inactive()->create(['username' => 'nonaktif']);

        Livewire::test(Login::class)
            ->set('login', 'nonaktif')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors('login');

        $this->assertGuest('audit');
    }

    #[Test]
    public function login_is_throttled_after_five_failed_attempts(): void
    {
        AuditUser::factory()->create(['username' => 'ziban']);

        $component = Livewire::test(Login::class)->set('login', 'ziban')->set('password', 'salah');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $component->call('authenticate');
        }

        $component->set('password', 'password')->call('authenticate')->assertHasErrors('login');
        $this->assertGuest('audit');
    }

    #[Test]
    public function a_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        $auditor = AuditUser::factory()->create();
        $this->actingAs($auditor);
        $auditor->update(['is_active' => false]);

        $this->get(route('audit.audits.index'))->assertRedirect(route('audit.login'));
        $this->assertGuest('audit');
    }

    #[Test]
    public function demo_quick_fill_is_not_available_outside_local(): void
    {
        Livewire::test(Login::class)->call('fillDemo', 'admin')->assertNotFound();
    }

    #[Test]
    public function logging_out_ends_the_session(): void
    {
        $this->actingAs(AuditUser::factory()->create())
            ->post(route('audit.logout'))
            ->assertRedirect(route('audit.login'));

        $this->assertGuest('audit');
    }
}
