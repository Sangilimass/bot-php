<?php
// File: src/Laravel/app/Services/TelegramService.php
namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private Client $client;
    private string $botToken;
    private string $channelId;

    public function __construct(
        string $botToken,
        string $channelId
    ) {
        $this->botToken = $botToken;
        $this->channelId = $channelId;
        $this->client = new Client([
            'base_uri' => 'https://api.telegram.org/bot' . $this->botToken . '/',
            'timeout' => 30,
        ]);
    }

    public function sendProduct(Product $product): ?int
    {
        $caption = $this->formatCaption($product);
        
        if (strlen($caption) > 1024) {
            $caption = substr($caption, 0, 1021) . '...';
        }

        $params = [
            'chat_id' => $this->channelId,
            'photo' => $product->image_url,
            'caption' => $caption,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode([
                'inline_keyboard' => [[
                    [
                        'text' => '🔥 Buy Now',
                        'url' => $product->affiliate_link
                    ]
                ]]
            ])
        ];

        try {
            $response = $this->client->post('sendPhoto', [
                'json' => $params
            ]);

            $data = json_decode($response->getBody(), true);
            
            if ($data['ok'] ?? false) {
                return $data['result']['message_id'];
            }

            Log::error('Telegram API error', ['response' => $data]);
            return null;

        } catch (RequestException $e) {
            if ($e->getResponse()?->getStatusCode() === 429) {
                $retryAfter = json_decode($e->getResponse()->getBody(), true)['parameters']['retry_after'] ?? 60;
                Log::warning('Telegram rate limit hit', ['retry_after' => $retryAfter]);
                throw new \RuntimeException('RATE_LIMIT', $retryAfter);
            }
            
            Log::error('Telegram API request failed', [
                'error' => $e->getMessage(),
                'product_id' => $product->id
            ]);
            return null;
        }
    }

    private function formatCaption(Product $product): string
    {
        $discountPercent = round((($product->price_original - $product->price_discount) / $product->price_original) * 100);
        
        return sprintf(
            "<b>%s</b>\n\n💰 <s>%s%s</s> ➜ <b>%s%s</b> (%d%% OFF)\n\n%s",
            htmlspecialchars($product->title),
            $product->currency,
            number_format($product->price_original, 2),
            $product->currency,
            number_format($product->price_discount, 2),
            $discountPercent,
            $product->affiliate_link
        );
    }
}