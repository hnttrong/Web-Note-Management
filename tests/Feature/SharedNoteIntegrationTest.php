<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class SharedNoteIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sharing_permissions_and_revoke(): void
    {
        Mail::fake();
        config(['services.realtime.secret'=>str_repeat('a',64),'services.realtime.url'=>'wss://example.test/ws']);
        $owner=User::factory()->create(); $recipient=User::factory()->create();
        $id=(string) Str::uuid(); $url='/member2/api/notes/'.$id;
        $this->actingAs($owner)->postJson('/member2/api/notes',['id'=>$id,'title'=>'Shared','content'=>'Original','version'=>0])->assertSuccessful();
        $share=$this->postJson($url.'/shares',['email'=>$recipient->email,'permission'=>'view'])->assertSuccessful()->json('data.id');
        $this->postJson('/notes/'.$id.'/lock',['password'=>'password123','password_confirmation'=>'password123'])->assertConflict();
        $this->actingAs($recipient)->getJson('/member2/api/notes')->assertJsonPath('0.permission','view');
        $this->getJson($url)->assertOk()->assertJsonPath('content','Original');
        $this->patchJson($url,['title'=>'Change','content'=>'Denied','version'=>1])->assertForbidden();
        $this->deleteJson($url,['version'=>1])->assertForbidden();
        $this->postJson($url.'/shares',['email'=>$owner->email,'permission'=>'edit'])->assertForbidden();
        $ticket=$this->postJson($url.'/realtime-ticket')->assertOk()->json('ticket');
        $payload=json_decode(base64_decode(strtr(explode('.',$ticket)[0],'-_','+/')),true);
        $this->assertSame('view',$payload['role']); $this->assertSame($id,$payload['noteId']);
        $this->actingAs($owner)->patchJson('/member2/api/shares/'.$share,['permission'=>'edit'])->assertOk();
        $this->actingAs($recipient)->patchJson($url,['title'=>'Updated','content'=>'Allowed','version'=>1])->assertOk()->assertJsonPath('version',2);
        $this->patchJson($url,['title'=>'Stale','content'=>'Denied','version'=>1])->assertConflict();
        $this->deleteJson($url,['version'=>2])->assertForbidden();
        $this->actingAs($owner)->deleteJson('/member2/api/shares/'.$share)->assertOk();
        $this->actingAs($recipient)->getJson($url)->assertNotFound();
        $this->getJson('/member2/api/notes')->assertExactJson([]);
        $this->postJson($url.'/realtime-ticket')->assertForbidden();
    }

    public function test_locked_note_cannot_be_shared(): void
    {
        Mail::fake(); $owner=User::factory()->create(); $recipient=User::factory()->create();
        $id=(string) Str::uuid();
        $this->actingAs($owner)->postJson('/member2/api/notes',['id'=>$id,'title'=>'Private','content'=>'Private','version'=>0])->assertSuccessful();
        $this->postJson('/notes/'.$id.'/lock',['password'=>'password123','password_confirmation'=>'password123'])->assertCreated();
        $this->postJson('/member2/api/notes/'.$id.'/shares',['email'=>$recipient->email,'permission'=>'edit'])->assertStatus(423);
        $this->postJson('/member2/api/notes/'.$id.'/realtime-ticket')->assertForbidden();
    }
}
