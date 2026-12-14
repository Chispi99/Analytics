<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Analytic;
use App\Models\Category;
use App\Models\Product;
use App\Services\AnalyticsTracker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request, AnalyticsTracker $analytics): Response
    {
        $search = trim((string) $request->string('q'));
        $categorySlug = trim((string) $request->string('category'));
        $brand = trim((string) $request->string('brand'));
        $minPrice = $request->filled('min_price') ? (float) $request->input('min_price') : null;
        $maxPrice = $request->filled('max_price') ? (float) $request->input('max_price') : null;
        $inStock = $request->boolean('in_stock');
        $sort = (string) $request->string('sort', 'featured');

        $query = Product::query()
            ->with('category')
            ->active()
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== '', function (Builder $builder) use ($categorySlug): void {
                $builder->whereHas('category', function (Builder $categoryQuery) use ($categorySlug): void {
                    $categoryQuery->where('slug', $categorySlug);
                });
            })
            ->when($brand !== '', fn (Builder $builder) => $builder->where('brand', $brand))
            ->when($minPrice !== null, fn (Builder $builder) => $builder->where('price', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $builder) => $builder->where('price', '<=', $maxPrice))
            ->when($inStock, fn (Builder $builder) => $builder->inStock());

        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        $products = $query->orderBy('id')->paginate(12)->withQueryString();

        $hasFilters = $search !== ''
            || $categorySlug !== ''
            || $brand !== ''
            || $minPrice !== null
            || $maxPrice !== null
            || $inStock;

        if ($hasFilters) {
            $analytics->track(Analytic::KEY_PRODUCT_SEARCH, [
                'request' => $request,
                'value' => $products->total(),
                'metadata' => [
                    'query' => $search !== '' ? $search : null,
                    'category' => $categorySlug !== '' ? $categorySlug : null,
                    'brand' => $brand !== '' ? $brand : null,
                    'min_price' => $minPrice,
                    'max_price' => $maxPrice,
                    'in_stock' => $inStock,
                    'sort' => $sort,
                    'results_count' => $products->total(),
                ],
            ]);
        }

        $analytics->trackImpressions($products->getCollection(), [
            'page' => $products->currentPage(),
            'sort' => $sort,
            'filtered' => $hasFilters,
        ], $request);

        $categories = Category::query()
            ->withCount(['products' => fn (Builder $builder) => $builder->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $brands = Product::query()
            ->active()
            ->whereNotNull('brand')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        return Inertia::render('products/Index', [
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => [
                'q' => $search,
                'category' => $categorySlug,
                'brand' => $brand,
                'min_price' => $request->input('min_price', ''),
                'max_price' => $request->input('max_price', ''),
                'in_stock' => $inStock,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Request $request, Product $product, AnalyticsTracker $analytics): Response
    {
        abort_unless($product->is_active, 404);

        $product->load('category');

        $analytics->track(Analytic::KEY_PRODUCT_VIEWED, [
            'request' => $request,
            'product_id' => $product->id,
            'value' => $product->price,
            'metadata' => [
                'product_name' => $product->name,
                'sku' => $product->sku,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name,
                'stock' => $product->stock,
            ],
        ]);

        $relatedProducts = Product::query()
            ->with('category')
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->limit(4)
            ->get();

        return Inertia::render('products/Show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
