<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ExternalApiService;
use Illuminate\Console\Command;
use Throwable;

class SyncApiData extends Command
{
    protected $signature = 'api:sync {--dateFrom= : Start date (Y-m-d)} {--dateTo= : End date (Y-m-d)}';

    protected $description = 'Synchronize data from external API (sales, orders, incomes, stocks)';

    public function handle(ExternalApiService $service): int
    {
        /** @var string|null $dateFrom */
        $dateFrom = $this->option('dateFrom');
        /** @var string|null $dateTo */
        $dateTo = $this->option('dateTo');

        $salesFrom = $dateFrom ?? now()->subDays(7)->toDateString();
        $salesTo = $dateTo ?? now()->toDateString();
        $stocksFrom = $dateFrom ?? now()->toDateString();

        try {
            $this->info("Syncing sales, orders, incomes from {$salesFrom} to {$salesTo}...");
            $service->syncSales($salesFrom, $salesTo);
            $service->syncOrders($salesFrom, $salesTo);
            $service->syncIncomes($salesFrom, $salesTo);

            $this->info("Syncing stocks for {$stocksFrom}...");
            $service->syncStocks($stocksFrom);

            $this->info('Synchronization finished.');
            return 0;
        } catch (Throwable $exception) {
            $this->error("Sync failed: {$exception->getMessage()}");
            return 1;
        }
    }
}

