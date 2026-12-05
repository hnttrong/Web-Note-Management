<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NoteShare;
use App\Models\User;
use App\Models\Notification;
use App\Mail\NoteSharedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NoteShareController extends Controller
{
    private function owner(Note $note): void
    {
        abort_unless((int) $note->user_id === (int) auth()->id(), 403, 'Chỉ chủ sở hữu được quản lý chia sẻ.');
    }

    public function index(Note $note)
    {
        $this->owner($note);
        return response()->json(['status'=>'success','data'=>$note->shares()->with('sharedWith:id,name,email')->get()]);
    }

    public function store(Request $request, Note $note)
    {
        $this->owner($note);
        $v = $request->validate(['email'=>'required|email|exists:users,email','permission'=>'required|in:view,edit']);
        $recipient = User::where('email', $v['email'])->firstOrFail();
        abort_if((int) $recipient->id === (int) auth()->id(), 422, 'Không thể chia sẻ với chính mình.');
        $share = DB::transaction(function () use ($note, $recipient, $v) {
            $locked = Note::whereKey($note->id)->lockForUpdate()->firstOrFail();
            $this->owner($locked);
            abort_if($locked->noteLock()->exists(), 423, 'Hãy tắt bảo vệ trước khi chia sẻ ghi chú.');
            $share = $locked->shares()->updateOrCreate(['shared_with'=>$recipient->id], ['shared_by'=>auth()->id(),'permission'=>$v['permission']]);
            Notification::create(['user_id'=>$recipient->id,'type'=>'note_shared','title'=>'Ghi chú mới được chia sẻ với bạn','message'=>auth()->user()->name.' đã chia sẻ một ghi chú với bạn.','data'=>['note_id'=>$locked->id,'shared_by'=>auth()->id(),'permission'=>$v['permission']]]);
            return $share;
        });
        // The in-app shared section works even when SMTP is unavailable. Do not require a queue worker.
        try { Mail::to($recipient->email)->send(new NoteSharedMail($note, auth()->user(), $v['permission'])); }
        catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Stillnote share email could not be sent.'); }
        return response()->json(['status'=>'success','data'=>$share->load('sharedWith:id,name,email')]);
    }

    public function update(Request $request, NoteShare $share)
    {
        $v = $request->validate(['permission'=>'required|in:view,edit']);
        return DB::transaction(function () use ($share, $v) {
            $note = Note::whereKey($share->note_id)->lockForUpdate()->firstOrFail();
            $this->owner($note);
            $share = $note->shares()->findOrFail($share->id);
            $share->update($v);
            return response()->json(['status'=>'success','data'=>$share->load('sharedWith:id,name,email')]);
        });
    }

    public function destroy(NoteShare $share)
    {
        return DB::transaction(function () use ($share) {
            $note = Note::whereKey($share->note_id)->lockForUpdate()->firstOrFail();
            $this->owner($note);
            $note->shares()->findOrFail($share->id)->delete();
            return response()->json(['status'=>'success']);
        });
    }
}
