<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;
class NotificationIntegrationTest extends TestCase
{
    use RefreshDatabase;
    public function test_share_notification_is_private_and_can_be_marked_read(): void
    {
        Mail::fake();
        $owner=User::factory()->create(); $recipient=User::factory()->create();
        $id=(string) Str::uuid();
        $this->actingAs($owner)->postJson('/member2/api/notes',['id'=>$id,'title'=>'Test','content'=>'Text','version'=>0])->assertSuccessful();
        $this->postJson('/member2/api/notes/'.$id.'/shares',['email'=>$recipient->email,'permission'=>'edit'])->assertSuccessful();
        $notification=Notification::where('user_id',$recipient->id)->firstOrFail();
        $this->getJson('/member2/api/notifications')->assertJsonPath('unread_count',0);
        $this->patchJson('/member2/api/notifications/'.$notification->id.'/read')->assertForbidden();
        $this->actingAs($recipient)->getJson('/member2/api/notifications')->assertJsonPath('unread_count',1)->assertJsonPath('data.0.data.note_id',$id);
        $this->patchJson('/member2/api/notifications/'.$notification->id.'/read')->assertOk();
        $this->getJson('/member2/api/notifications')->assertJsonPath('unread_count',0);
        $this->patchJson('/member2/api/notifications/read-all')->assertOk();
    }
}
