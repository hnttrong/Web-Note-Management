<?php
namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Member2IntegrationTest extends TestCase
{
    use RefreshDatabase;
    private function createNote(User $user): string
    {
        $id = (string) Str::uuid();
        $this->actingAs($user)->postJson('/member2/api/notes', ['id'=>$id,'title'=>'Private','content'=>'Original','version'=>0])->assertSuccessful()->assertJsonPath('version',1);
        return $id;
    }
    public function test_owner_crud_and_stale_version(): void
    {
        $id = $this->createNote(User::factory()->create());
        $url = '/member2/api/notes/'.$id;
        $this->patchJson($url,['title'=>'Updated','content'=>'New','version'=>1])->assertOk()->assertJsonPath('version',2);
        $this->patchJson($url,['title'=>'Stale','content'=>'Stale','version'=>1])->assertConflict()->assertJsonPath('current.content','New');
        $this->getJson($url)->assertOk()->assertJsonPath('content','New');
        $this->deleteJson($url,['version'=>2])->assertOk();
        $this->assertDatabaseMissing('notes',['id'=>$id]);
    }
    public function test_other_account_cannot_read_update_delete_or_create_same_id(): void
    {
        $id = $this->createNote(User::factory()->create());
        $url = '/member2/api/notes/'.$id;
        $this->actingAs(User::factory()->create());
        $this->getJson('/member2/api/notes')->assertExactJson([]);
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url,['title'=>'Unauthorized','content'=>'Unauthorized','version'=>1])->assertNotFound();
        $this->deleteJson($url,['version'=>1])->assertNotFound();
        $this->postJson('/member2/api/notes',['id'=>$id,'title'=>'Unauthorized','content'=>'Unauthorized','version'=>0])->assertNotFound();
        $this->assertDatabaseHas('notes',['id'=>$id,'content'=>'Original','version'=>1]);
    }
    public function test_real_routes_require_unlock_and_hide_list_content(): void
    {
        $id = $this->createNote(User::factory()->create());
        $url = '/member2/api/notes/'.$id;
        $this->postJson("/notes/$id/lock", ['password'=>'note-password','password_confirmation'=>'note-password'])->assertCreated();
        $this->getJson('/member2/api/notes')->assertJsonPath('0.locked',true)->assertJsonPath('0.content','')->assertJsonPath('0.title','');
        $this->getJson($url)->assertStatus(423);
        $this->patchJson($url,['title'=>'Updated','content'=>'Changed','version'=>2])->assertStatus(423);
        $this->deleteJson($url,['version'=>2])->assertStatus(423);
        $this->postJson($url.'/images',[])->assertStatus(423);
        $this->getJson($url.'/images/1')->assertStatus(423);
        $this->deleteJson($url.'/images/1',['version'=>2])->assertStatus(423);
        $this->postJson("/notes/$id/unlock",['password'=>'incorrect'])->assertUnprocessable();
        $this->postJson("/notes/$id/unlock",['password'=>'note-password'])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('content','Original')->assertJsonPath('locked',true);
        $this->patchJson($url,['title'=>'Updated','content'=>'Changed','version'=>2])->assertOk()->assertJsonPath('content','Changed');
        $this->deleteJson($url,['version'=>3])->assertOk();
        $this->assertDatabaseMissing('note_locks',['note_id'=>$id]);
    }
    public function test_image_access_is_protected_and_lock_changes_revoke_session(): void
    {
        Storage::fake('local');
        $id = $this->createNote(User::factory()->create());
        $url = '/member2/api/notes/'.$id;
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9tykAAAAAASUVORK5CYII=');
        $r=$this->post($url.'/images',['version'=>1,'image'=>UploadedFile::fake()->createWithContent('test.png',$png)],['Accept'=>'application/json'])->assertSuccessful();
        $image=$r->json('images.0.id');
        $this->postJson("/notes/$id/lock",['password'=>'note-password','password_confirmation'=>'note-password'])->assertCreated();
        $this->getJson($url.'/images/'.$image)->assertStatus(423);
        $this->postJson("/notes/$id/unlock",['password'=>'note-password'])->assertOk();
        $this->get($url.'/images/'.$image)->assertOk();
        $this->putJson("/notes/$id/lock",['current_password'=>'note-password','password'=>'new-password','password_confirmation'=>'new-password'])->assertOk();
        $this->getJson($url)->assertStatus(423);
        $this->getJson($url.'/images/'.$image)->assertStatus(423);
    }
}
