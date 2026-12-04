<?php

namespace App\Http\Controllers;

use App\Models\NoteLock;
use App\Notes\NoteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NoteLockController extends Controller
{
    public function page(Request $request, int $note, NoteAccess $access): View
    {
        return view('notes.security', [
            'noteId' => $note,
            'locked' => $access->lock($request, $note) !== null,
        ]);
    }

    public function show(Request $request, int $note, NoteAccess $access): JsonResponse
    {
        return response()->json(['is_locked' => $access->lock($request, $note) !== null]);
    }

    public function store(Request $request, int $note, NoteAccess $access): JsonResponse
    {
        abort_if($access->lock($request, $note), 409, 'Ghi chú đã được khóa.');
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);

        $request->user()->noteLocks()->create([
            'note_id' => $note,
            'password_hash' => Hash::make($data['password']),
            'revision' => Str::uuid()->toString(),
        ]);
        $request->session()->forget('unlocked_notes.'.$note);

        return response()->json(['is_locked' => true], 201);
    }

    public function unlock(Request $request, int $note, NoteAccess $access): JsonResponse
    {
        $lock = $access->lock($request, $note);
        abort_unless($lock, 404);
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], $lock->password_hash)) {
            throw ValidationException::withMessages(['password' => 'Mật khẩu ghi chú không đúng.']);
        }

        $request->session()->put('unlocked_notes.'.$note, $lock->revision);

        return response()->json(['unlocked' => true]);
    }

    public function update(Request $request, int $note, NoteAccess $access): JsonResponse
    {
        $lock = $access->lock($request, $note);
        abort_unless($lock, 404);
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $lock->password_hash)) {
            throw ValidationException::withMessages(['current_password' => 'Mật khẩu ghi chú hiện tại không đúng.']);
        }

        $lock->update(['password_hash' => Hash::make($data['password']), 'revision' => Str::uuid()->toString()]);
        $request->session()->forget('unlocked_notes.'.$note);

        return response()->json(['is_locked' => true]);
    }

    public function destroy(Request $request, int $note, NoteAccess $access): JsonResponse
    {
        $lock = $access->lock($request, $note);
        abort_unless($lock, 404);
        $data = $request->validate(['current_password' => ['required', 'string']]);

        if (! Hash::check($data['current_password'], $lock->password_hash)) {
            throw ValidationException::withMessages(['current_password' => 'Mật khẩu ghi chú hiện tại không đúng.']);
        }

        $lock->delete();
        $request->session()->forget('unlocked_notes.'.$note);

        return response()->json(['is_locked' => false]);
    }
}
