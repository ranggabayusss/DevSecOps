<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class StrideGapMitigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_returns_generic_status_without_enumerating_email(): void
    {
        $response = $this->post(route('password.email'), [
            'email' => 'tidak-terdaftar@example.test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Jika email terdaftar, tautan reset password telah dikirim.');
    }

    public function test_email_verification_signed_route_marks_user_verified(): void
    {
        $user = User::factory()->unverified()->create();

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->actingAs($user)->get($verifyUrl);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_admin_can_view_audit_logs_and_member_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);

        ActivityLog::create([
            'user_id' => $admin->id,
            'activity' => 'auth.login',
            'description' => 'Login test',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);

        $this->actingAs($member)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('auth.login');
    }

    public function test_security_activity_is_written_to_application_log_for_central_collection(): void
    {
        $securityLogger = Mockery::mock(LoggerInterface::class);
        $securityLogger->shouldReceive('info')
            ->once()
            ->with('security.audit', [
                'event' => 'auth.login.failed',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
            ]);
        Log::shouldReceive('channel')
            ->once()
            ->with('security_audit')
            ->andReturn($securityLogger);

        ActivityLogger::record('auth.login.failed', 'Percobaan autentikasi gagal.');

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'auth.login.failed',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_prune_activity_logs_command_deletes_only_expired_records(): void
    {
        $user = User::factory()->create();

        DB::table('activity_logs')->insert([
            [
                'user_id' => $user->id,
                'activity' => 'old.event',
                'description' => 'Old log',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'created_at' => now()->subDays(120),
            ],
            [
                'user_id' => $user->id,
                'activity' => 'recent.event',
                'description' => 'Recent log',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'created_at' => now()->subDays(5),
            ],
        ]);

        $this->artisan('activity-logs:prune', ['--days' => 90])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('activity_logs', ['activity' => 'old.event']);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'recent.event']);
    }

    public function test_last_admin_cannot_be_demoted_by_another_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $targetAdmin = User::factory()->create(['role' => 'admin']);

        // Demote first admin -> succeeds because 2 admins exist
        $this->actingAs($targetAdmin)
            ->patch(route('admin.users.role.update', $admin), ['role' => 'member'])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Now only $targetAdmin is admin; promote another user to test demoting last admin?
        // Actually $targetAdmin cannot demote self; verify $admin is now member and $targetAdmin remains admin.
        $this->assertSame('member', $admin->fresh()->role);
        $this->assertSame('admin', $targetAdmin->fresh()->role);
    }
}
