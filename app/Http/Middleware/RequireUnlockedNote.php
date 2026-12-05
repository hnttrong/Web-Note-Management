<?php

namespace App\Http\Middleware;

use App\Notes\NoteAccess;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireUnlockedNote
{
    public function __construct(private NoteAccess $access) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeNote = $request->route('note');
        $noteId = $routeNote instanceof Model ? (string) $routeNote->getKey() : (string) $routeNote;
        $this->access->assertReadableUnlocked($request, $noteId);

        return $next($request);
    }
}
