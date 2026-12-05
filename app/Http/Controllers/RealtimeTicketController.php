<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RealtimeTicketController extends Controller
{
    /** Issue a short-lived, note-scoped ticket for the WebSocket server. */
    public function store(Request $request, Note $note)
    {
        $user = Auth::user();
        $isOwner = (int) $note->user_id === (int) $user->id;
        $share = $note->shares()->where('shared_with', $user->id)->first();

        if ((!$isOwner && !$share) || $note->noteLock()->exists()) {
            return response()->json(['status' => 'error', 'message' => 'Bạn không có quyền sửa ghi chú này.'], 403);
        }

        $secret = (string) config('services.realtime.secret');
        if ($secret === '') {
            return response()->json(['status' => 'error', 'message' => 'Dịch vụ cộng tác chưa được cấu hình.'], 503);
        }

        $payload = [
            'noteId' => (string) $note->id,
            'userId' => (int) $user->id,
            'userName' => (string) ($user->display_name ?: $user->email),
            'role' => $isOwner ? 'owner' : $share->permission,
            'exp' => now()->addMinutes(3)->timestamp,
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encoded, $secret);

        return response()->json(['status' => 'success', 'ticket' => $encoded . '.' . $signature, 'url' => config('services.realtime.url', '')]);
    }
}
