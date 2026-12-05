<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ViewAndMailRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_project_blades_compile_to_valid_php(): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
            $compiled = tempnam(sys_get_temp_dir(), 'blade');
            try {
                file_put_contents($compiled, Blade::compileString(file_get_contents($file->getPathname())));
                $lint = new Process([PHP_BINARY, '-l', $compiled]);
                $lint->run();
                $this->assertTrue($lint->isSuccessful(), $file->getPathname().': '.$lint->getErrorOutput().$lint->getOutput());
            } finally {
                unlink($compiled);
            }
        }
    }

    public function test_pages_use_shared_navigation_and_render(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/member2-shell')->assertOk();
        $this->actingAs(User::factory()->unverified()->create());
        foreach (['/home', '/labels', '/profile'] as $path) {
            $this->get($path)->assertOk()->assertSee('shared-nav')->assertSee('Gửi lại email');
        }
    }

    public function test_placeholder_smtp_credentials_are_rejected_without_sending(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'diachi@gmail.com', 'mail.mailers.smtp.password' => 'mat_khau_ung_dung',
            'mail.from.address' => 'diachi@gmail.com']);
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->postJson('/email/verification-notification')->assertStatus(503)
            ->assertJsonPath('message', 'Chưa cấu hình máy chủ gửi email. Vui lòng kiểm tra cấu hình SMTP.');
        Notification::assertNothingSent();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_with_test_transport_sends_notification(): void
    {
        Notification::fake();
        config(['mail.default' => 'array']);
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->postJson('/email/verification-notification')->assertOk();
        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }
}
