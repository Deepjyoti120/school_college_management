<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\Auth\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_request_an_otp_from_the_login_screen()
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $response = $this->post('/login/otp', [
            'email' => $user->email,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status');
        Notification::assertSentTo($user, LoginOtpNotification::class);
        $this->assertNotNull($user->fresh()->login_otp_hash);
    }

    public function test_users_can_authenticate_using_the_login_screen_with_a_valid_otp()
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->post('/login/otp', [
            'email' => $user->email,
        ]);

        $otp = null;

        Notification::assertSentTo($user, LoginOtpNotification::class, function (LoginOtpNotification $notification) use (&$otp) {
            $otp = $notification->otp;

            return true;
        });

        $response = $this->post('/login', [
            'email' => $user->email,
            'otp' => $otp,
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertNull($user->fresh()->login_otp_hash);
    }

    public function test_users_can_not_authenticate_with_an_invalid_otp()
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->post('/login/otp', [
            'email' => $user->email,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'otp' => '000000',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
