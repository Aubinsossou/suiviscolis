<?php

namespace Tests\Feature;

use App\Mail\AdminCustomerRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_notifies_the_configured_administrator(): void
    {
        Mail::fake();
        config(['mail.delivery_admin_address' => 'admin@example.test']);

        $this->post(route('account.register'), [
            'name' => 'Kunde Beispiel', 'email' => 'kunde@example.test',
            'password' => 'secure-password-2026', 'password_confirmation' => 'secure-password-2026',
        ])->assertRedirect(route('account.index'));

        Mail::assertSent(AdminCustomerRegistered::class, fn ($mail) => $mail->hasTo('admin@example.test') && $mail->customer->email === 'kunde@example.test');
    }

    public function test_registration_is_saved_if_the_administrative_mail_fails(): void
    {
        config(['mail.delivery_admin_address' => 'admin@example.test']);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Mail unavailable'));

        $this->post(route('account.register'), [
            'name' => 'Kunde Beispiel', 'email' => 'kunde@example.test',
            'password' => 'secure-password-2026', 'password_confirmation' => 'secure-password-2026',
        ])->assertRedirect(route('account.index'));

        $this->assertDatabaseHas('users', ['email' => 'kunde@example.test']);
    }
}
