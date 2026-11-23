<?php

namespace App\Http\Controllers;

use App\Services\CrmPublicClient;
use Illuminate\Contracts\View\View;

/** Marketing products come from the CRM's public API (single source of truth); nothing is stored locally. */
class ProductController extends Controller
{
    public function __construct(private readonly CrmPublicClient $catalog) {}

    public function index(): View
    {
        return view('products.index', ['products' => $this->catalog->products()]);
    }

    public function show(string $locale, string $slug): View
    {
        $product = $this->catalog->product($slug) ?? abort(404);
        $whatsappUrl = $product->getWhatsAppUrl($locale);

        return view('products.show', compact('product', 'whatsappUrl'));
    }
}
