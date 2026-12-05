<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Notes\NoteAccess;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Member2Controller
{
    private function fail(int $status, string $message, array $extra = []): never
    {
        throw new HttpResponseException(
            response()->json(['error' => $message] + $extra, $status)
        );
    }

    private function userData($user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'display_name' => $user->name,
            'verified' => $user->hasVerifiedEmail(),
        ];
    }

    public function session(Request $request)
    {
        return response()
            ->json([
                'user' => $this->userData($request->user()),
                'demo' => false,
                'csrf' => csrf_token(),
                'realtime_url' => config('services.realtime.url', ''),
                'labels' => $request->user()?->labels()->orderBy('name')->get(['id','name']) ?? [],
            ])
            ->header('Cache-Control', 'no-store');
    }

    private function get(Request $request, string $id, bool $write = false, bool $ownerOnly = false): Note
    {
        $query = Note::whereKey($id);

        if ($write) {
            $query->lockForUpdate();
        }

        $note = $query->first();

        if (! $note) {
            $this->fail(404, 'Không tìm thấy ghi chú.');
        }

        if ((int) $note->user_id !== (int) $request->user()->id) {
            $share = $note->shares()->where('shared_with', $request->user()->id)->first();
            if (! $share) $this->fail(404, 'Không tìm thấy ghi chú.');
            if ($ownerOnly || ($write && $share->permission !== 'edit')) {
                $this->fail(403, 'Bạn không có quyền thực hiện thao tác này.');
            }
        }
        return $note;
    }

    private function unlocked(Request $request, Note $note): void
    {
        app(NoteAccess::class)->assertReadableUnlocked($request, (string) $note->id);
    }

    private function data(Note $note, bool $reveal = false): array
    {
        $locked = $note->relationLoaded('noteLock')
            ? $note->noteLock !== null
            : $note->noteLock()->exists();
        $redact = $locked && ! $reveal;
        $uid = (int) auth()->id();
        $owner = (int) $note->user_id === $uid;
        $share = $owner
            ? null
            : ($note->relationLoaded('shares')
                ? $note->shares->firstWhere('shared_with', $uid)
                : $note->shares()->where('shared_with', $uid)->first());
        $labels = $owner
            ? ($note->relationLoaded('labels')
                ? $note->labels->where('user_id', $uid)->map->only(['id', 'name'])->values()->all()
                : $note->labels()->where('labels.user_id', $uid)->get(['labels.id', 'labels.name'])->toArray())
            : [];
        $images = $redact
            ? []
            : ($note->relationLoaded('images') ? $note->images : $note->images()->get())
                ->map(fn ($image) => [
                    'id' => $image->id,
                    'name' => $image->name,
                    'url' => "/member2/api/notes/{$note->id}/images/{$image->id}",
                ])->all();

        return [
            'id' => $note->id,
            'user_id' => $note->user_id,
            'title' => $redact ? '' : $note->title,
            'content' => $redact ? '' : $note->content,
            'version' => $note->version,
            'created_at' => $note->created_at->toISOString(),
            'updated_at' => $note->updated_at->toISOString(),
            'locked' => $locked,
            'pinned_at' => $note->pinned_at?->toISOString(),
            'shared' => ! $owner || ($note->relationLoaded('shares')
                ? $note->shares->isNotEmpty()
                : $note->shares()->exists()),
            'permission' => $owner ? 'owner' : ($share?->permission ?? 'view'),
            'shared_by_name' => $owner ? null : $note->user?->name,
            'shared_at' => $share?->created_at?->toISOString(),
            'labels' => $labels,
            'images' => $images,
        ];
    }

    private function version(Request $request, Note $note): void
    {
        $values = $request->validate([
            'version' => 'required|integer|min:1',
        ]);

        if ((int) $values['version'] !== $note->version) {
            $this->fail(409, 'Máy chủ có phiên bản mới hơn.', [
                'current' => $this->data($note, true),
            ]);
        }
    }

    private function text(Request $request): array
    {
        $values = $request->validate([
            'title' => 'present|nullable|string|max:200',
            'content' => 'present|nullable|string|max:100000',
        ]);

        return [
            'title' => $values['title'] ?? '',
            'content' => $values['content'] ?? '',
        ];
    }

    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $notes = Note::where(function ($q) use ($uid) {
            $q->where('user_id', $uid)->orWhere(function ($q) use ($uid) {
                $q->whereHas('shares', fn ($q) => $q->where('shared_with', $uid))->whereDoesntHave('noteLock');
            });
        })
            ->with([
                'noteLock',
                'shares',
                'user:id,name',
                'labels' => fn ($query) => $query->where('labels.user_id', $uid),
                'images',
            ])
            ->latest('updated_at')
            ->get()
            ->map(fn ($note) => $this->data($note));

        return response()
            ->json($notes)
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $id)
    {
        $note = $this->get($request, $id);
        $this->unlocked($request, $note);

        return response()
            ->json($this->data($note, true))
            ->header('Cache-Control', 'no-store');
    }

    public function create(Request $request)
    {
        $values = $request->validate([
            'id' => 'required|uuid',
            'version' => 'required|integer|in:0',
        ]);
        $text = $this->text($request);

        return DB::transaction(function () use ($request, $values, $text) {
            $existing = Note::whereKey($values['id'])->lockForUpdate()->first();

            if ($existing) {
                if ((int) $existing->user_id !== (int) $request->user()->id) {
                    $this->fail(404, 'Không tìm thấy ghi chú.');
                }

                $this->unlocked($request, $existing);

                if ($existing->title === $text['title'] && $existing->content === $text['content']) {
                    return $this->data($existing, true);
                }

                $this->fail(409, 'Ghi chú đã tồn tại.', [
                    'current' => $this->data($existing, true),
                ]);
            }

            $note = Note::create($text + [
                'id' => $values['id'],
                'user_id' => $request->user()->id,
                'version' => 1,
            ]);

            return $this->data($note, true);
        });
    }

    public function update(Request $request, string $id)
    {
        $text = $this->text($request);

        return DB::transaction(function () use ($request, $id, $text) {
            $note = $this->get($request, $id, true);
            $this->unlocked($request, $note);
            $this->version($request, $note);

            $note->fill($text);
            $note->version++;
            $note->save();

            return $this->data($note, true);
        });
    }

    public function destroy(Request $request, string $id)
    {
        $paths = DB::transaction(function () use ($request, $id) {
            $note = $this->get($request, $id, true, true);
            $this->unlocked($request, $note);
            $this->version($request, $note);

            $paths = $note->images()->pluck('path')->all();
            $note->delete();

            return $paths;
        });

        Storage::disk('local')->delete($paths);

        return ['deleted' => true];
    }

    public function organize(Request $request, string $id)
    {
        $values = $request->validate(['pinned' => 'sometimes|boolean', 'labels' => 'sometimes|array', 'labels.*' => 'integer|distinct']);
        return DB::transaction(function () use ($request, $id, $values) {
            $note = $this->get($request, $id, true, true);
            $this->unlocked($request, $note);
            if (array_key_exists('pinned', $values)) {
                $note->pinned_at = $values['pinned'] ? ($note->pinned_at ?? now()) : null;
                $note->save();
            }
            if (array_key_exists('labels', $values)) {
                $ids = $request->user()->labels()->whereIn('id', $values['labels'])->pluck('id');
                abort_unless($ids->count() === count($values['labels']), 422, 'Nhãn không hợp lệ.');
                $note->labels()->sync($ids);
            }
            return $this->data($note, true);
        });
    }

    public function upload(Request $request, string $id)
    {
        $request->validate([
            'image' => 'required|file|image|mimes:jpeg,png,webp|max:5120',
        ]);

        $file = $request->file('image');
        $path = null;

        try {
            return DB::transaction(function () use ($request, $id, $file, &$path) {
                $note = $this->get($request, $id, true);
                $this->unlocked($request, $note);
                $this->version($request, $note);

                $path = $file->store('member2-images', 'local');

                if (! $path) {
                    $this->fail(500, 'Không thể lưu hình ảnh.');
                }

                $note->images()->create([
                    'name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
                    'path' => $path,
                    'mime' => $file->getMimeType(),
                ]);

                $note->version++;
                $note->save();

                return $this->data($note, true);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    public function image(Request $request, string $id, string $image)
    {
        $note = $this->get($request, $id);
        $this->unlocked($request, $note);
        $noteImage = $note->images()->findOrFail($image);

        abort_unless(Storage::disk('local')->exists($noteImage->path), 404);

        return response()->file(
            Storage::disk('local')->path($noteImage->path),
            [
                'Content-Type' => $noteImage->mime,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function removeImage(Request $request, string $id, string $image)
    {
        [$result, $path] = DB::transaction(function () use ($request, $id, $image) {
            $note = $this->get($request, $id, true);
            $this->unlocked($request, $note);
            $this->version($request, $note);

            $noteImage = $note->images()->findOrFail($image);
            $path = $noteImage->path;
            $noteImage->delete();

            $note->version++;
            $note->save();

            return [$this->data($note, true), $path];
        });

        Storage::disk('local')->delete($path);

        return $result;
    }
}
