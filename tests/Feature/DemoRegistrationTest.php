<?php

namespace Tests\Feature;

use App\Mail\DemoRegistrationRequested;
use App\Models\Admin;
use App\Models\DemoRegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'demo.enabled' => true,
            'demo.registration_recipient' => 'hello@n-ovira.com',
        ]);
    }

    public function test_registration_routes_are_disabled_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_registration_request_waits_for_approval_and_notifies_recipient(): void
    {
        Mail::fake();

        $this->post('/register', $this->registrationData())
            ->assertRedirect(route('register'));

        $request = DemoRegistrationRequest::query()->firstOrFail();

        $this->assertSame('pending', $request->status);
        $this->assertSame('employee', $request->role);
        $this->assertSame('demo.user@example.com', $request->pending_email);
        $this->assertNotSame('Demo-password-123', $request->password_hash);
        $this->assertDatabaseMissing('users', ['email' => 'demo.user@example.com']);
        $this->assertDatabaseMissing('admins', ['email_admin' => 'demo.user@example.com']);

        Mail::assertSent(DemoRegistrationRequested::class, fn (DemoRegistrationRequested $mail) => $mail->hasTo('hello@n-ovira.com'));
    }

    public function test_approved_employee_request_creates_an_employee_once(): void
    {
        Mail::fake();
        $approvalUrl = null;

        $this->post('/register', $this->registrationData())
            ->assertRedirect(route('register'));

        Mail::assertSent(DemoRegistrationRequested::class, function (DemoRegistrationRequested $mail) use (&$approvalUrl): bool {
            $approvalUrl = $mail->reviewUrl;

            return true;
        });

        $this->assertNotNull($approvalUrl);
        $this->get($approvalUrl)->assertOk();
        $this->post($approvalUrl, ['decision' => 'approve'])->assertOk();
        $this->post($approvalUrl, ['decision' => 'approve'])->assertNotFound();

        $user = User::query()->where('email', 'demo.user@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Demo-password-123', $user->password));
        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseHas('demo_registration_requests', [
            'email' => 'demo.user@example.com',
            'status' => 'approved',
            'pending_email' => null,
            'password_hash' => null,
            'approval_token_hash' => null,
        ]);
    }

    public function test_approved_admin_request_creates_an_admin_account(): void
    {
        Mail::fake();
        $approvalUrl = null;

        $this->post('/register', $this->registrationData(['role' => 'admin']))
            ->assertRedirect(route('register'));

        Mail::assertSent(DemoRegistrationRequested::class, function (DemoRegistrationRequested $mail) use (&$approvalUrl): bool {
            $approvalUrl = $mail->reviewUrl;

            return true;
        });

        $this->post($approvalUrl, ['decision' => 'approve'])->assertOk();

        $admin = Admin::query()->where('email_admin', 'demo.user@example.com')->firstOrFail();
        $this->assertTrue($admin->checkPassword('Demo-password-123'));
        $this->assertSame(0, User::query()->count());
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'role' => 'employee',
            'first_name' => 'Demo',
            'last_name' => 'User',
            'email' => 'demo.user@example.com',
            'phone' => '+261 34 00 000 00',
            'password' => 'Demo-password-123',
            'password_confirmation' => 'Demo-password-123',
        ], $overrides);
    }
}
