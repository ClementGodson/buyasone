<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_rounds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->unsignedInteger('target_quantity');
            $table->dateTime('closes_at');
            $table->unsignedInteger('next_target_quantity')->nullable();
            $table->unsignedInteger('next_duration_minutes')->nullable();
            $table->timestamps();
            $table->unique(['offer_id', 'number']);
        });
        Schema::table('group_buy_requests', function (Blueprint $table): void {
            $table->foreignId('deal_round_id')->nullable()->constrained()->restrictOnDelete();
        });
        DB::table('offers')->orderBy('id')->chunkById(100, function ($offers): void {
            foreach ($offers as $offer) {
                $roundId = DB::table('deal_rounds')->insertGetId([
                    'offer_id' => $offer->id, 'number' => 1, 'target_quantity' => $offer->target_quantity,
                    'closes_at' => $offer->closes_at, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('group_buy_requests')->where('offer_id', $offer->id)->update(['deal_round_id' => $roundId]);
            }
        });
        Schema::table('group_buy_requests', function (Blueprint $table): void {
            $table->index(['buyer_id', 'deal_round_id']);
        });
        Schema::table('group_buy_requests', function (Blueprint $table): void {
            $table->dropUnique(['buyer_id', 'offer_id']);
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->foreignId('deal_round_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('group_buy_request_id')->constrained()->restrictOnDelete();
            $table->uuid('checkout_key')->unique();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_kobo');
            $table->unsignedBigInteger('total_kobo');
            $table->string('status');
            $table->timestamps();
            $table->index(['deal_round_id', 'status']);
        });
        Schema::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('status');
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->string('contact_phone', 20)->nullable();
            $table->boolean('show_call')->default(false);
            $table->boolean('show_whatsapp')->default(false);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Round and payment history must not be deleted by rollback. Restore a verified backup instead.');
    }
};
