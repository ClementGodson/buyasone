<?php

namespace Tests\Feature;

use App\Http\DealRoundManager;
use App\Models\GroupBuyRequest;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MySqlRoundConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'mysql' || ! str_starts_with(DB::connection()->getDatabaseName(), 'buyasone_test_')) {
            $this->markTestSkipped('Requires a dedicated buyasone_test_ MySQL database.');
        }
    }

    private function requestFor(User $buyer, Offer $offer, int $roundId, int $quantity): GroupBuyRequest
    {
        return GroupBuyRequest::create(['buyer_id' => $buyer->id, 'offer_id' => $offer->id, 'deal_round_id' => $roundId, 'quantity' => $quantity, 'unit_price_kobo' => $offer->price_kobo, 'total_kobo' => $offer->price_kobo * $quantity]);
    }

    private function race(Offer $offer, array $operations): array
    {
        $base = storage_path('app/round-race-'.Str::uuid());
        $worker = <<<'PHP'
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
file_put_contents($argv[2].'.ready', '1');
$deadline = microtime(true) + 50;
while (! is_file($argv[3]) && microtime(true) < $deadline) { usleep(10000); }
try {
    if ($argv[4] === 'checkout') {
        $request = App\Models\GroupBuyRequest::findOrFail((int) $argv[5]);
        $buyer = App\Models\User::findOrFail((int) $argv[6]);
        app(App\Http\DealRoundManager::class)->checkout($request, $buyer, $argv[7]);
    } else {
        $vendor = App\Models\User::findOrFail((int) $argv[6]);
        Illuminate\Support\Facades\Auth::setUser($vendor);
        $request = Illuminate\Http\Request::create('/', 'POST', ['confirm' => '1']);
        $request->setUserResolver(fn () => $vendor);
        app(App\Http\Controllers\VendorOfferController::class)->unpublish($request, App\Models\Offer::findOrFail((int) $argv[5]), app(App\Http\DealRoundManager::class));
    }
    echo json_encode(['ok' => true]);
} catch (Throwable $error) {
    echo json_encode(['ok' => false, 'class' => get_class($error), 'message' => $error->getMessage()]);
}
PHP;
        $processes = [];
        DB::beginTransaction();
        try {
            Offer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            foreach ($operations as $index => $operation) {
                $command = [PHP_BINARY, '-r', $worker, base_path(), $base.$index, $base.'.go', $operation['type'], (string) $operation['id'], (string) $operation['user'], (string) Str::uuid()];
                $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($process);
                fclose($pipes[0]);
                $processes[] = [$process, $pipes];
            }
            $deadline = microtime(true) + 50;
            while ((! is_file($base.'0.ready') || ! is_file($base.'1.ready')) && microtime(true) < $deadline) {
                usleep(20000);
            }
            $this->assertFileExists($base.'0.ready');
            $this->assertFileExists($base.'1.ready');
            file_put_contents($base.'.go', '1');
            usleep(500000);
            DB::commit();
            $results = [];
            foreach ($processes as [$process, $pipes]) {
                $output = stream_get_contents($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exit = proc_close($process);
                $this->assertSame(0, $exit, $error);
                $decoded = json_decode($output, true);
                $this->assertIsArray($decoded, $output.' '.$error);
                $results[] = $decoded;
            }

            return $results;
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ([$base.'0.ready', $base.'1.ready', $base.'.go'] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    public function test_two_connections_cannot_reserve_the_same_final_units(): void
    {
        $offer = Offer::factory()->create(['published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $round = app(DealRoundManager::class)->latestRound($offer);
        $a = User::factory()->create(['account_type' => 'buyer']);
        $b = User::factory()->create(['account_type' => 'buyer']);
        $one = $this->requestFor($a, $offer, $round->id, 5);
        $two = $this->requestFor($b, $offer, $round->id, 5);
        $results = $this->race($offer, [['type' => 'checkout', 'id' => $one->id, 'user' => $a->id], ['type' => 'checkout', 'id' => $two->id, 'user' => $b->id]]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result['ok'])));
        $failure = array_values(array_filter($results, fn ($result) => ! $result['ok']))[0];
        $this->assertSame(ValidationException::class, $failure['class']);
        $this->assertSame(5, $round->reservedUnits());
        $this->assertSame(0, $round->fundedUnits());
    }

    public function test_checkout_and_unpublish_cannot_both_succeed(): void
    {
        $vendor = User::factory()->create(['account_type' => 'vendor']);
        $buyer = User::factory()->create(['account_type' => 'buyer']);
        $offer = Offer::factory()->create(['vendor_id' => $vendor->id, 'published_at' => now(), 'closes_at' => now()->addDay(), 'target_quantity' => 5, 'stock_quantity' => 5]);
        $round = app(DealRoundManager::class)->latestRound($offer);
        $request = $this->requestFor($buyer, $offer, $round->id, 1);
        $results = $this->race($offer, [['type' => 'checkout', 'id' => $request->id, 'user' => $buyer->id], ['type' => 'unpublish', 'id' => $offer->id, 'user' => $vendor->id]]);
        $this->assertSame(1, count(array_filter($results, fn ($result) => $result['ok'])));
        $failure = array_values(array_filter($results, fn ($result) => ! $result['ok']))[0];
        $this->assertSame(ValidationException::class, $failure['class']);
        $this->assertFalse($offer->fresh()->unpublished_at !== null && $round->reservedUnits() > 0);
    }
}
