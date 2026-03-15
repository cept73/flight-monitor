<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BatchDigestService;
use Illuminate\Console\Command;

class SendDigest extends Command
{
    protected $signature = 'digest:send 
                            {--channel= : Отправить только для конкретного канала}
                            {--force : Отправить даже если rate limit}
                            {--cleanup : Очистить старые записи после отправки}';
    
    protected $description = 'Send pending flight deal digests to Telegram channels';

    public function __construct(
        private readonly BatchDigestService $batchService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $channel = $this->option('channel');

        $force = $this->option('force');

        if ($channel) {
            $this->info("Sending digest for channel: {$channel}" . ($force ? ' (force)' : ''));
            $success = $this->batchService->sendDigestForChannel($channel, $force);
            
            if ($success) {
                $this->info('✓ Digest sent successfully');
            } else {
                $this->error('✗ Failed to send digest (rate limit or no deals)');
                return 1;
            }
        } else {
            $this->info('Sending all pending digests...');
            
            $results = $this->batchService->sendAllDigests();
            
            if (empty($results)) {
                $this->warn('No pending deals found');
                return 0;
            }

            $this->table(['Channel', 'Status'], array_map(
                fn ($channel, $success) => [
                    $channel,
                    $success ? '✓ Sent' : '✗ Failed'
                ],
                array_keys($results),
                $results
            ));

            $successCount = count(array_filter($results));
            $total = count($results);
            $this->info("Sent {$successCount}/{$total} digests");
        }

        // Очистка старых записей
        if ($this->option('cleanup')) {
            $this->info('Cleaning up old deals...');
            $deleted = $this->batchService->cleanupOldDeals();
            $this->info("Deleted {$deleted} old records");
        }

        return 0;
    }
}
