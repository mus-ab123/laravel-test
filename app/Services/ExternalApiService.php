<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;

class ExternalApiService
{
    public function __construct(
        private string $baseUrl,
        private string $apiKey
    ) {}

    public function syncSales(string $dateFrom, string $dateTo): void
    {
        $this->syncData('sales', 'api/sales', $dateFrom, $dateTo);
    }

    public function syncOrders(string $dateFrom, string $dateTo): void
    {
        $this->syncData('orders', 'api/orders', $dateFrom, $dateTo);
    }

    public function syncIncomes(string $dateFrom, string $dateTo): void
    {
        $this->syncData('incomes', 'api/incomes', $dateFrom, $dateTo);
    }

    public function syncStocks(string $dateFrom): void
    {
        $this->syncData('stocks', 'api/stocks', $dateFrom, null);
    }

    private function syncData(string $type, string $endpoint, string $dateFrom, ?string $dateTo): void
    {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');
        $page = 1;
        $limit = 500;

        while (true) {
            $params = [
                'key' => $this->apiKey,
                'limit' => $limit,
                'page' => $page,
            ];

            if ($dateFrom !== null) {
                $params['dateFrom'] = $dateFrom;
            }
            if ($dateTo !== null) {
                $params['dateTo'] = $dateTo;
            }

            $response = Http::retry(3, 200)
                ->timeout(15)
                ->get($url, $params);

            if ($response->failed()) {
                $response->throw();
            }

            $items = $response->json();

            if (!is_array($items)) {
                break;
            }

            if (isset($items['data']) && is_array($items['data'])) {
                $items = $items['data'];
            } elseif (isset($items['results']) && is_array($items['results'])) {
                $items = $items['results'];
            }

            if (empty($items)) {
                break;
            }

            $records = [];
            $now = Carbon::now()->toDateTimeString();

            foreach ($items as $item) {
                $records[] = [
                    'external_id' => $this->extractExternalId($item, $type),
                    'date' => $this->extractDate($item, $type) ?? $now,
                    'raw_data' => json_encode($item, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table($type)->upsert(
                $records,
                ['external_id', 'date'],
                ['raw_data', 'updated_at']
            );

            if (count($items) < $limit) {
                break;
            }

            $page++;
        }
    }

    private function extractExternalId(array $item, string $type): string
    {
        $keys = match ($type) {
            'sales' => ['sale_id', 'saleId', 'id', 'external_id'],
            'orders' => ['g_number', 'gNumber', 'order_id', 'orderId', 'id', 'external_id'],
            'incomes' => ['income_id', 'incomeId', 'id', 'external_id'],
            'stocks' => ['stock_id', 'stockId', 'id', 'external_id'],
            default => ['id', 'external_id'],
        };

        foreach ($keys as $key) {
            if (isset($item[$key])) {
                return (string) $item[$key];
            }
        }

        return md5(serialize($item));
    }

    private function extractDate(array $item, string $type): ?string
    {
        $keys = match ($type) {
            'sales' => ['date', 'sale_date', 'saleDate', 'datetime'],
            'orders' => ['date', 'order_date', 'orderDate', 'datetime'],
            'incomes' => ['date', 'income_date', 'incomeDate', 'datetime'],
            'stocks' => ['date', 'last_change_date', 'lastChangeDate', 'datetime'],
            default => ['date', 'datetime'],
        };

        foreach ($keys as $key) {
            if (!empty($item[$key])) {
                try {
                    return Carbon::parse($item[$key])->toDateTimeString();
                } catch (\Exception) {
                }
            }
        }

        return null;
    }
}
