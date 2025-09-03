<?php
// File: src/Laravel/app/Jobs/SendProductJob.php
namespace App\Jobs;

use App\Models\Product;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 60;

    public function __construct(
        private Product $product
    ) {}

    public function handle(TelegramService $telegram): void
    {
        try {
            $messageId = $telegram->sendProduct($this->product);
            
            if ($messageId) {
                $this->product->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'telegram_message_id' => $messageId,
                ]);
                Log::info('Product sent to Telegram', ['product_id' => $this->product->id]);
            } else {
                throw new \Exception('Failed to send to Telegram');
            }

        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'RATE_LIMIT') {
                $this->release($e->getCode());
                return;
            }
            
            $this->fail($e);
        } catch (\Exception $e) {
            $this->fail($e);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->product->update(['status' => 'failed']);
        Log::error('Failed to send product', [
            'product_id' => $this->product->id,
            'error' => $exception->getMessage()
        ]);
    }
}