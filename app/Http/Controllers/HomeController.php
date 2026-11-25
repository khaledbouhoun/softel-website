<?php

namespace App\Http\Controllers;

use App\Services\CrmPublicClient;

class HomeController extends Controller
{
    public function __construct(private readonly CrmPublicClient $crm) {}

    public function index()
    {
        // The three latest live posts (pinned first); empty when there is none or the CRM is unreachable.
        return view('home.index', ['latestNews' => $this->crm->news(1, 3)['items']]);
    }

    public function about()
    {
        return view('about');
    }
}
