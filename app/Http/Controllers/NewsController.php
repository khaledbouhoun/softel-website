<?php

namespace App\Http\Controllers;

use App\Services\CrmPublicClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** News / announcements come from the CRM's public API (single source of truth); nothing is stored locally. */
class NewsController extends Controller
{
    private const PER_PAGE = 9;

    public function __construct(private readonly CrmPublicClient $crm) {}

    public function index(Request $request): View
    {
        $result = $this->crm->news(max(1, (int) $request->query('page', 1)), self::PER_PAGE);

        return view('news.index', [
            'posts' => $result['items'],
            'currentPage' => (int) ($result['meta']['current_page'] ?? 1),
            'lastPage' => (int) ($result['meta']['last_page'] ?? 1),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        return view('news.show', ['post' => $this->crm->newsPost($slug) ?? abort(404)]);
    }
}
