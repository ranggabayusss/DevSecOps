<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders_the_request_form(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Password');
    }

    public function test_reset_link_request_sends_notification_for_a_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'rider@example.test']);

        $response = $this->post(route('password.email'), [
            'email' => '  RIDER@ExAmPlE.TeSt ',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Jika email terdaftar, tautan reset password telah dikirim.');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'rider@example.test',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'auth.password_reset_requested',
        ]);
    }

    public function test_reset_password_page_renders_with_token_and_email(): void
    {
        $this->get(route('password.reset', [
            'token' => 'token-uji',
            'email' => 'rider@example.test',
        ]))
            ->assertOk()
            ->assertSee('Reset Password')
            ->assertSee('token-uji')
            ->assertSee('rider@example.test');
    }

    public function test_valid_token_updates_password_and_redirects_to_login(): void
    {
        $user = User::factory()->create([
            'email' => 'rider@example.test',
            'password' => 'Password!Lama1',
        ]);
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'rider@example.test',
            'password' => 'Password!Baru2',
            'password_confirmation' => 'Password!Baru2',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Password berhasil diperbarui. Silakan login kembali.');

        $user->refresh();
        $this->assertTrue(Hash::check('Password!Baru2', $user->password));
        $this->assertNotNull($user->remember_token);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'activity' => 'auth.password_reset',
        ]);
    }

    public function test_invalid_token_returns_an_error_and_keeps_the_current_password(): void
    {
        $user = User::factory()->create([
            'email' => 'rider@example.test',
            'password' => 'Password!Lama1',
        ]);
        $resetUrl = route('password.reset', [
            'token' => 'token-palsu',
            'email' => 'rider@example.test',
        ]);

        $response = $this->from($resetUrl)->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => 'rider@example.test',
            'password' => 'Password!Baru2',
            'password_confirmation' => 'Password!Baru2',
        ]);

        $response->assertRedirect($resetUrl);
        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Password!Lama1', $user->fresh()->password));
    }

    public function test_weak_password_is_rejected_without_changing_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'rider@example.test',
            'password' => 'Password!Lama1',
        ]);
        $token = Password::createToken($user);
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => 'rider@example.test',
        ]);

        $response = $this->from($resetUrl)->post(route('password.update'), [
            'token' => $token,
            'email' => 'rider@example.test',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertRedirect($resetUrl);
        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Password!Lama1', $user->fresh()->password));
    }
}
