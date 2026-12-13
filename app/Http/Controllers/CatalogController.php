<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CatalogController extends Controller
{
    public function index(Request $request, CatalogService $catalog): View
    {
        return view('catalog.index', $catalog->browse(
            $request->integer('category_id'),
            is_string($request->query('q')) ? trim(mb_substr($request->query('q'), 0, 255)) : '',
            is_string($request->query('sort')) ? $request->query('sort') : '',
            $request->integer('page', 1),
        ));
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('catalog.show', ['product' => $product->load('category')]);
    }
}
