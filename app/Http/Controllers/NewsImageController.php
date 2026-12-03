<?php

namespace App\Http\Controllers;

use App\Services\CrmPublicClient;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves news images through the website. The CRM stores uploads on its own server (often private / LAN) and its
 * APP_URL is not guaranteed to be reachable from visitors' browsers, so the website fetches the file server-side
 * (like the rest of the CRM data), keeps a local copy and serves it with long-lived cache headers.
 */
class NewsImageController extends Controller
{
    public const PATTERN = '[A-Za-z0-9_-]{1,100}\.(?:png|jpe?g|webp|gif)';

    public function __invoke(CrmPublicClient $crm, string $file): BinaryFileResponse
    {
        $dir = storage_path('app/news-media');
        $path = $dir.'/'.$file;

        if (! is_file($path)) {
            $binary = $crm->newsImage($file);
            abort_if($binary === null, 404);

            File::ensureDirectoryExists($dir);
            File::put($path, $binary);
        }

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
