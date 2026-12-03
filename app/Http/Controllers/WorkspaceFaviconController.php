<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkspaceFaviconController extends Controller
{
    public function show(?Company $company = null)
    {
        $icon = $this->icons($company)->first();
        $headers = [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($icon === null) {
            $default = @file_get_contents(public_path('favicon.ico'));
            abort_if($default === false || $default === '', 404);

            return response($default, 200, $headers + ['Content-Type' => 'image/x-icon']);
        }

        return response(base64_decode($icon->image_base64), 200, $headers + ['Content-Type' => $icon->mime_type]);
    }

    public function edit(?Company $company = null)
    {
        return view('shared.workspace-branding', [
            'company' => $company,
            'hasCustomIcon' => $this->icons($company)->exists(),
        ]);
    }

    public function update(Request $request, ?Company $company = null)
    {
        $data = $request->validate([
            'favicon' => ['required', 'file', 'max:512'],
        ]);

        [$mimeType, $contents] = $this->prepareIcon($data['favicon']->get());
        $encoded = base64_encode($contents);

        // A single row per workspace makes replacement atomic and keeps the image with its settings.
        DB::table('workspace_favicons')->upsert([
            'workspace' => $this->workspace($company),
            'mime_type' => $mimeType,
            'image_base64' => $encoded,
        ], ['workspace'], ['mime_type', 'image_base64']);

        return $this->saved($request, 'Browser tab icon updated.', 'data:'.$mimeType.';base64,'.$encoded);
    }

    public function destroy(Request $request, ?Company $company = null)
    {
        $this->icons($company)->delete();

        return $this->saved($request, 'Default browser tab icon restored.');
    }

    private function icons(?Company $company): Builder
    {
        return DB::table('workspace_favicons')->where('workspace', $this->workspace($company));
    }

    private function workspace(?Company $company): string
    {
        return $company === null ? 'platform' : 'company:'.$company->getKey();
    }

    private function saved(Request $request, string $message, ?string $image = null)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'image' => $image])
            : back()->with('status', $message);
    }

    private function prepareIcon(string $contents): array
    {
        $size = @getimagesizefromstring($contents);
        $type = $size[2] ?? null;

        if ($type === IMAGETYPE_ICO && $size[0] === 32 && $size[1] === 32) {
            return ['image/x-icon', $contents];
        }

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            && $size[0] === $size[1] && $size[0] >= 32 && $size[0] <= 1024) {
            $source = @imagecreatefromstring($contents);
            if ($source !== false) {
                $icon = imagecreatetruecolor(32, 32);
                imagealphablending($icon, false);
                imagesavealpha($icon, true);
                imagecopyresampled($icon, $source, 0, 0, 0, 0, 32, 32, $size[0], $size[1]);

                ob_start();
                try {
                    if (imagepng($icon)) {
                        return ['image/png', ob_get_contents()];
                    }
                } finally {
                    ob_end_clean();
                }
            }
        }

        throw ValidationException::withMessages([
            'favicon' => 'Choose a 32 × 32 px ICO or a square PNG, JPEG, or WebP from 32 to 1024 px.',
        ]);
    }
}
