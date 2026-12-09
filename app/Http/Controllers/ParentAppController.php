<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\App;
use Illuminate\View\View;

class ParentAppController extends Controller
{
    /**
     * Arabic-only landing page for the "فضاء الولي" Parent App.
     */
    public function index(): View
    {
        App::setLocale('ar');

        view()->share('currentLocale', 'ar');
        view()->share('isRtl', true);
        view()->share('singleLocalePage', true);

        return view('parentapp.index', [
            'apkDownloadUrl' => $this->apkDownloadUrl(),
        ]);
    }

    /**
     * Only expose the APK link when a valid HTTPS URL is configured.
     */
    private function apkDownloadUrl(): ?string
    {
        $url = trim((string) config('services.parentapp.apk_url'));

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : null;
    }
}
