<?php

namespace Database\Seeders;

use App\Models\PaymentAttempt;
use Illuminate\Database\Seeder;
use RuntimeException;

class SimulatedOrdersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Simulated orders may only be seeded in local or testing environments.');
        }

        PaymentAttempt::factory()->create();
    }
}
