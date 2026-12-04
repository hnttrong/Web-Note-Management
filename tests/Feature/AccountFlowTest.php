<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_logs_in_and_sends_verification_without_blocking_unverified_access(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'Trọng', 'email' => 'trong@example.com',
            'password' => 'secure-password', 'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'trong@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/home')->assertOk()->assertSee('Email chưa xác minh');
    }

    public function test_registration_rejects_duplicate_email_and_wrong_confirmation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->post('/register', [
            'name' => 'A', 'email' => 'taken@example.com',
            'password' => 'secure-password', 'password_confirmation' => 'secure-password',
        ])->assertSessionHasErrors('email');
        $this->post('/register', [
            'name' => 'A', 'email' => 'new@example.com',
            'password' => 'secure-password', 'password_confirmation' => 'wrong-password',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_requires_correct_password_and_logout_invalidates_session(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-password')]);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirect(route('home'));
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_password_reset_requires_valid_link_and_does_not_auto_login(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $message) use (&$token): bool {
            $token = $message->token;

            return true;
        });
        $payload = ['email' => $user->email, 'password' => 'replacement-password', 'password_confirmation' => 'replacement-password'];
        $this->post('/reset-password', ['token' => 'bad-token', ...$payload])->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, ...$payload])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    public function test_profile_update_and_password_change_validate_current_password(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['password' => Hash::make('original-password')]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9tykAAAAAASUVORK5CYII=');
        $this->actingAs($user)->put('/profile', [
            'name' => 'Tên mới', 'email' => $user->email, 'avatar' => UploadedFile::fake()->createWithContent('avatar.png', $png),
        ])->assertRedirect();
        $this->assertSame('Tên mới', $user->fresh()->name);
        Storage::disk('local')->assertExists($user->fresh()->avatar_path);
        $this->put('/profile/password', [
            'current_password' => 'bad', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', [
            'current_password' => 'original-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_email_change_requires_verification_again(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user)->put('/profile', ['name' => $user->name, 'email' => 'changed@example.com'])->assertRedirect();
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_only_valid_unexpired_verification_link_activates_account(): void
    {
        $user = User::factory()->unverified()->create();
        $valid = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($expired)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->get($valid)->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
