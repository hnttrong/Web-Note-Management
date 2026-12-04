<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireUnlockedNote;
use App\Models\NoteLock;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NoteLockTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function noteFor(User $user): int
    {
        if (! Schema::hasTable('notes')) {
            Schema::create('notes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id');
            });
        }

        return DB::table('notes')->insertGetId(['user_id' => $user->id]);
    }

    public function test_each_view_edit_and_delete_requires_unlock_after_setting_password(): void
    {
        $user = User::factory()->create();
        $note = $this->noteFor($user);
        Route::match(['GET', 'PUT', 'DELETE'], '/test-notes/{note}', fn () => response()->json(['ok' => true]))
            ->middleware(['web', 'auth', RequireUnlockedNote::class]);

        $this->actingAs($user)->postJson("/notes/$note/lock", [
            'password' => 'private-password', 'password_confirmation' => 'private-password',
        ])->assertCreated()->assertJsonPath('is_locked', true);

        $lock = NoteLock::where('note_id', $note)->firstOrFail();
        $this->assertTrue(Hash::check('private-password', $lock->password_hash));
        $this->assertNotSame('private-password', $lock->password_hash);
        $this->getJson("/test-notes/$note")->assertStatus(423);
        $this->putJson("/test-notes/$note")->assertStatus(423);
        $this->deleteJson("/test-notes/$note")->assertStatus(423);

        $this->postJson("/notes/$note/unlock", ['password' => 'wrong'])->assertUnprocessable();
        $this->getJson("/test-notes/$note")->assertStatus(423);
        $this->postJson("/notes/$note/unlock", ['password' => 'private-password'])->assertOk();
        $this->getJson("/test-notes/$note")->assertOk();
        $this->putJson("/test-notes/$note")->assertOk();
        $this->deleteJson("/test-notes/$note")->assertOk();
    }

    public function test_changing_password_requires_current_password_and_revokes_prior_unlock(): void
    {
        $user = User::factory()->create();
        $note = $this->noteFor($user);
        Route::get('/test-notes/{note}', fn () => response()->json(['ok' => true]))
            ->middleware(['web', 'auth', RequireUnlockedNote::class]);

        $this->actingAs($user)->postJson("/notes/$note/lock", [
            'password' => 'private-password', 'password_confirmation' => 'private-password',
        ])->assertCreated();
        $this->postJson("/notes/$note/unlock", ['password' => 'private-password'])->assertOk();
        $this->putJson("/notes/$note/lock", [
            'current_password' => 'wrong', 'password' => 'new-private', 'password_confirmation' => 'new-private',
        ])->assertUnprocessable();
        $this->putJson("/notes/$note/lock", [
            'current_password' => 'private-password', 'password' => 'new-private', 'password_confirmation' => 'new-private',
        ])->assertOk();
        $this->getJson("/test-notes/$note")->assertStatus(423);
        $this->postJson("/notes/$note/unlock", ['password' => 'private-password'])->assertUnprocessable();
        $this->postJson("/notes/$note/unlock", ['password' => 'new-private'])->assertOk();
        $this->getJson("/test-notes/$note")->assertOk();
    }

    public function test_disabling_lock_requires_current_password_and_another_owner_cannot_touch_it(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $note = $this->noteFor($owner);
        $this->actingAs($owner)->postJson("/notes/$note/lock", [
            'password' => 'private-password', 'password_confirmation' => 'private-password',
        ])->assertCreated();

        $this->actingAs($other)->getJson("/notes/$note/lock")->assertNotFound();
        $this->get("/notes/$note/security")->assertNotFound();
        $this->postJson("/notes/$note/unlock", ['password' => 'private-password'])->assertNotFound();
        $this->actingAs($owner)->deleteJson("/notes/$note/lock", ['current_password' => 'wrong'])->assertUnprocessable();
        $this->get("/notes/$note/security")->assertOk()->assertSee('Tắt bảo vệ');
        $this->assertDatabaseHas('note_locks', ['note_id' => $note]);
        $this->deleteJson("/notes/$note/lock", ['current_password' => 'private-password'])->assertOk()->assertJsonPath('is_locked', false);
        $this->assertDatabaseMissing('note_locks', ['note_id' => $note]);
    }
}
