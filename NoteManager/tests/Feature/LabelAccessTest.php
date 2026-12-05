<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LabelAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_create_rename_and_delete_own_label(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/labels', ['name' => 'Công việc'])->assertRedirect();
        $label = $user->labels()->firstOrFail();
        $this->assertSame('Công việc', $label->name);
        $this->put('/labels/'.$label->id, ['name' => 'Học tập'])->assertRedirect();
        $this->assertSame('Học tập', $label->fresh()->name);
        $this->delete('/labels/'.$label->id)->assertRedirect();
        $this->assertDatabaseMissing('labels', ['id' => $label->id]);
    }

    public function test_other_user_cannot_view_or_mutate_labels(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $label = Label::factory()->for($owner)->create(['name' => 'Bí mật']);

        $this->actingAs($other)->get('/labels')->assertOk()->assertDontSee('Bí mật');
        $this->put('/labels/'.$label->id, ['name' => 'Đổi'])->assertNotFound();
        $this->delete('/labels/'.$label->id)->assertNotFound();
        $this->assertSame('Bí mật', $label->fresh()->name);
    }

    public function test_duplicate_label_name_is_rejected_within_an_account(): void
    {
        $user = User::factory()->create();
        Label::factory()->for($user)->create(['name' => 'Việc làm']);
        $this->actingAs($user)->post('/labels', ['name' => 'Việc làm'])->assertSessionHasErrors('name');
        $this->assertSame(1, $user->labels()->count());
    }

    public function test_guest_cannot_manage_labels(): void
    {
        $this->get('/labels')->assertRedirect(route('login'));
        $this->post('/labels', ['name' => 'X'])->assertRedirect(route('login'));
    }

    public function test_label_text_is_escaped_in_html(): void
    {
        $user = User::factory()->create();
        Label::factory()->for($user)->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get('/labels')->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
