<?php
// File: src/Laravel/app/Console/Commands/PollApifyCommand.php
namespace App\Console\Commands;

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\TelegramService;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PollApifyCommand extends Command
{
    protected $signature = 'apify:poll 
                            {--interval=300 : Polling interval in seconds}
                            {--limit=50 : Items per request}';
    
    protected $description = 'Poll Apify dataset for new items';

    private Client $client;
    private string $apiToken;
    private string $datasetId;

    public function __construct()
    {
        parent::__construct();
        
        $this->apiToken = config('services.apify.token');
        $this->datasetId = config('services.apify.dataset_id');
        
        $this->client = new Client([
            'base_uri' => 'https://api.apify.com/v2/',
            'timeout' => 30,
        ]);
    }

    public function handle(AffiliateLinkBuilder $linkBuilder, TelegramService $telegram): int
    {
        $this->info('Starting Apify polling...');
        
        try {
            $response = $this->client->get("datasets/{$this->datasetId}/items", [
                'query' => [
                    'token' => $this->apiToken,
                    'format' => 'json',
                    'limit' => $this->option('limit'),
                    'offset' => 0,
                    'desc' => 1,
                ]
            ]);

            $items = json_decode($response->getBody(), true);
            
            foreach ($items as $item) {
                $this->processItem($item, $linkBuilder, $telegram);
            }

            $this->info(sprintf('Processed %d items', count($items)));
            return Command::SUCCESS;

        } catch (\Exception $e) {
            Log::error('Apify polling failed', ['error' => $e->getMessage()]);
            $this->error('Polling failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function processItem(array $item, AffiliateLinkBuilder $linkBuilder, TelegramService $telegram): void
    {
        // Same as WebhookController::processItem
    }
}