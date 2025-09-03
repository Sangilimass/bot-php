<?php
// File: src/Laravel/app/Http/Controllers/WebhookController.php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function apify(Request $request, AffiliateLinkBuilder $linkBuilder, TelegramService $telegram)
    {
        $items = $request->all();
        
        if (!is_array($items)) {
            return response()->json(['error' => 'Invalid data format'], 400);
        }

        foreach ($items as $item) {
            $this->processItem($item, $linkBuilder, $telegram);
        }

        return response()->json(['status' => 'ok']);
    }

    private function processItem(array $item, AffiliateLinkBuilder $linkBuilder, TelegramService $telegram): void
    {
        try {
            $normalized = $this->normalizeData($item);
            $fingerprint = Product::generateFingerprint($normalized);
            
            $existing = Product::where('fingerprint', $fingerprint)->first();
            if ($existing) {
                Log::info('Duplicate item skipped', ['asin' => $normalized['asin']]);
                return;
            }

            $existingAsin = Product::where('asin', $normalized['asin'])
                ->where('status', 'sent')
                ->first();

            if ($existingAsin && !$existingAsin->hasPriceChanged($normalized)) {
                Log::info('Same price item skipped', ['asin' => $normalized['asin']]);
                return;
            }

            $product = Product::create([
                'asin' => $normalized['asin'],
                'title' => $normalized['title'],
                'image_url' => $normalized['image_url'],
                'price_original' => $normalized['price_original'],
                'price_discount' => $normalized['price_discount'],
                'currency' => $normalized['currency'],
                'affiliate_link' => $linkBuilder->build($normalized['url']),
                'fingerprint' => $fingerprint,
                'apify_item_id' => $normalized['apify_item_id'] ?? null,
            ]);

            if ($existingAsin) {
                $product->status = 'sent';
                $product->save();
                Log::info('Price change detected, will send update', [
                    'asin' => $normalized['asin'],
                    'old_price' => $existingAsin->price_discount,
                    'new_price' => $normalized['price_discount']
                ]);
            }

            dispatch(new \App\Jobs\SendProductJob($product));

        } catch (\Exception $e) {
            Log::error('Failed to process item', [
                'error' => $e->getMessage(),
                'item' => $item
            ]);
        }
    }

    private function normalizeData(array $item): array
    {
        return [
            'asin' => $item['asin'] ?? $item['productId'] ?? '',
            'title' => $item['title'] ?? $item['productTitle'] ?? '',
            'image_url' => $item['image'] ?? $item['imageUrl'] ?? '',
            'price_original' => (float) ($item['price_original'] ?? $item['originalPrice'] ?? 0),
            'price_discount' => (float) ($item['price_discount'] ?? $item['discountPrice'] ?? 0),
            'currency' => $item['currency'] ?? 'INR',
            'url' => $item['url'] ?? $item['productUrl'] ?? '',
            'apify_item_id' => $item['itemId'] ?? null,
        ];
    }
}