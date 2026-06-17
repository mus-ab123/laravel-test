<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncApiDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_command_fetches_and_upserts_data(): void
    {
        Http::fake([
            '*/api/sales*' => Http::sequence()
                ->push([
                    [
                        'sale_id' => 'sale_1',
                        'date' => '2026-06-10 12:00:00',
                        'amount' => 100,
                    ],
                    [
                        'sale_id' => 'sale_2',
                        'date' => '2026-06-11',
                        'amount' => 200,
                    ]
                ])
                ->push([]),
            '*/api/orders*' => Http::sequence()
                ->push([
                    [
                        'g_number' => 'order_1',
                        'date' => '2026-06-10 13:00:00',
                        'status' => 'new',
                    ]
                ])
                ->push([]),
            '*/api/incomes*' => Http::sequence()
                ->push([
                    [
                        'income_id' => 'income_1',
                        'date' => '2026-06-10',
                        'total' => 500,
                    ]
                ])
                ->push([]),
            '*/api/stocks*' => Http::sequence()
                ->push([
                    [
                        'stock_id' => 'stock_1',
                        'date' => '2026-06-12 16:00:00',
                        'quantity' => 10,
                    ]
                ])
                ->push([]),
        ]);

        $exitCode = $this->artisan('api:sync', [
            '--dateFrom' => '2026-06-10',
            '--dateTo' => '2026-06-12',
        ])->run();

        $this->assertSame(0, $exitCode);

        $this->assertDatabaseCount('sales', 2);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('incomes', 1);
        $this->assertDatabaseCount('stocks', 1);

        $sale1 = DB::table('sales')->where('external_id', 'sale_1')->first();
        $sale2 = DB::table('sales')->where('external_id', 'sale_2')->first();

        $this->assertEquals('2026-06-10 12:00:00', $sale1->date);
        $this->assertEquals('2026-06-11 00:00:00', $sale2->date);

        Http::assertSent(function ($request) {
            if (str_contains($request->url(), 'api/stocks')) {
                return $request['dateFrom'] === '2026-06-10' && !isset($request['dateTo']);
            }
            return true;
        });

        $exitCodeSecond = $this->artisan('api:sync', [
            '--dateFrom' => '2026-06-10',
            '--dateTo' => '2026-06-12',
        ])->run();

        $this->assertSame(0, $exitCodeSecond);
        $this->assertDatabaseCount('sales', 2);
    }
}

