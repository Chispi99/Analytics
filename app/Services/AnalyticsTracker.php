<?php

namespace App\Services;

use App\Models\Analytic;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class AnalyticsTracker
{
    /**
     * Record a single analytic event.
     *
     * @param  array{
     *     user_id?: int|null,
     *     product_id?: int|null,
     *     order_id?: int|null,
     *     value?: float|int|string|null,
     *     metadata?: array<string, mixed>|null,
     *     request?: Request|null,
     * }  $attributes
     */
    public function track(string $key, array $attributes = []): ?Analytic
    {
        try {
            $request = $attributes['request'] ?? (app()->bound('request') ? request() : null);

            $userId = array_key_exists('user_id', $attributes)
                ? $attributes['user_id']
                : Auth::id();

            $sessionId = null;
            if ($request instanceof Request && $request->hasSession()) {
                $sessionId = $request->session()->getId();
            }

            return Analytic::create([
                'key' => $key,
                'user_id' => $userId,
                'product_id' => $attributes['product_id'] ?? null,
                'order_id' => $attributes['order_id'] ?? null,
                'session_id' => $sessionId,
                'value' => $attributes['value'] ?? null,
                'metadata' => $attributes['metadata'] ?? null,
                'ip_address' => $request instanceof Request ? $request->ip() : null,
                'user_agent' => $request instanceof Request ? $request->userAgent() : null,
                'url' => $request instanceof Request ? Str::limit($request->fullUrl(), 1024, '') : null,
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Record impression events for multiple products efficiently.
     *
     * @param  iterable<int, Product>  $products
     * @param  array<string, mixed>  $metadata
     */
    public function trackImpressions(iterable $products, array $metadata = [], ?Request $request = null): void
    {
        try {
            $request ??= app()->bound('request') ? request() : null;
            $userId = Auth::id();
            $sessionId = ($request instanceof Request && $request->hasSession())
                ? $request->session()->getId()
                : null;
            $ip = $request instanceof Request ? $request->ip() : null;
            $userAgent = $request instanceof Request ? $request->userAgent() : null;
            $url = $request instanceof Request ? Str::limit($request->fullUrl(), 1024, '') : null;
            $now = now();
            $encodedMetadata = $metadata !== [] ? json_encode($metadata) : null;

            $rows = [];
            foreach ($products as $product) {
                $rows[] = [
                    'key' => Analytic::KEY_PRODUCT_IMPRESSION,
                    'user_id' => $userId,
                    'product_id' => $product->id,
                    'order_id' => null,
                    'session_id' => $sessionId,
                    'value' => $product->price,
                    'metadata' => $encodedMetadata,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'url' => $url,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                Analytic::insert($rows);
            }
        } catch (Throwable) {
            // Analytics tracking must never disrupt the storefront response.
        }
    }
}
