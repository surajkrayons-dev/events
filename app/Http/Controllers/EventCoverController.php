<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EventCoverController extends Controller
{
    public function show(Request $request, Company $company, Event $event)
    {
        $user = $request->user();
        abort_unless($event->cover_path && (
            $event->published_at || ($user && ! $user->isEntryOnly() && $user->canAccessEvent($event))
        ), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($event->cover_path), 404);

        return $disk->response($event->cover_path, 'event-cover.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, Company $company, Event $event)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [Role::SuperAdmin, Role::SubAdmin], true) && $user->canAccessEvent($event), 403);
        $data = $request->validate([
            'remove' => ['sometimes', 'boolean'],
            'cover' => ['required_unless:remove,1', 'image', 'mimes:jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
        ]);
        $disk = Storage::disk('local');
        $path = null;
        if (! $request->boolean('remove')) {
            $image = @imagecreatefromstring($data['cover']->get());
            if ($image === false) {
                throw ValidationException::withMessages(['cover' => 'Choose a readable JPEG, PNG or WebP image.']);
            }

            $image = imagesx($image) > 1600 ? imagescale($image, 1600) : $image;
            abort_if($image === false, 422, 'The image could not be resized.');
            ob_start();
            try {
                $encoded = imagejpeg($image, null, 86);
                $contents = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            $path = 'event-covers/'.bin2hex(random_bytes(20)).'.jpg';
            abort_unless($encoded && $disk->put($path, $contents), 500, 'Could not save the cover.');
        }

        try {
            $old = DB::transaction(function () use ($company, $event, $path, $user) {
                if ($user->role === Role::SubAdmin) {
                    $admin = $company->admin()->whereKey($user->id)->lockForUpdate()->first();
                    abort_unless($admin?->canAccessEvent($event), 403);
                }
                $current = Event::lockForUpdate()->findOrFail($event->id);
                $old = $current->cover_path;
                $current->cover_path = $path;
                $current->save();

                return $old;
            }, attempts: 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                $disk->delete($path);
            }
            throw $error;
        }
        if ($old !== null) {
            $disk->delete($old);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $path ? 'Cover updated.' : 'Cover removed.',
                'url' => $path ? route('registration.cover', [$company, $event, 'v' => basename($path)]) : null,
            ]);
        }

        return back()->with('status', $path ? 'Cover updated.' : 'Cover removed.');
    }
}
