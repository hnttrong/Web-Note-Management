<?php

namespace App\Notes;

use App\Models\NoteLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoteAccess
{
    public function assertOwned(Request $request, string $noteId): void
    {
        abort_unless(DB::table('notes')->where('id', $noteId)->where('user_id', $request->user()->id)->exists(), 404);
    }

    public function lock(Request $request, string $noteId): ?NoteLock
    {
        $this->assertOwned($request, $noteId);

        return NoteLock::query()->where('note_id', $noteId)->where('user_id', $request->user()->id)->first();
    }

    public function assertReadableUnlocked(Request $request, string $noteId): void
    {
        $note = \App\Models\Note::findOrFail($noteId);
        $uid = (int) $request->user()->id;
        if ((int) $note->user_id === $uid) {
            $this->assertUnlocked($request, $noteId);
            return;
        }
        abort_unless($note->shares()->where('shared_with', $uid)->exists(), 404);
        abort_if($note->noteLock()->exists(), 423, 'Ghi chú được bảo vệ.');
    }

    public function assertUnlocked(Request $request, string $noteId): void
    {
        $lock = $this->lock($request, $noteId);

        abort_if($lock && $request->session()->get('unlocked_notes.'.$noteId) !== $lock->revision, 423, 'Cần nhập mật khẩu ghi chú.');
    }
}
