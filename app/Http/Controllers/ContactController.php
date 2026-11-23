<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Direct contact details plus a call to action: visitors register in the customer area, where they become a
 * tracked prospect in the CRM (demos, trials, tickets). There is no detached message form any more.
 */
class ContactController extends Controller
{
    public function create(Request $request): View
    {
        $slug = (string) $request->query('product', '');
        $product = preg_match('/^[a-z0-9-]{1,100}$/i', $slug) ? $slug : null;

        return view('contact', ['registerParams' => array_filter(['product' => $product])]);
    }

    /** Old form endpoint (cached pages, bookmarks): send the visitor to the sign-up page instead. */
    public function store(string $locale): RedirectResponse
    {
        return redirect()->route('portal.register', $locale, 303);
    }
}
