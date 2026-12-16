<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('users')->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title', 160);
            $table->text('description');
            $table->string('category', 80);
            $table->string('image_path')->nullable();
            $table->string('demo_image_url', 2048)->nullable();
            $table->unsignedBigInteger('price_kobo');
            $table->unsignedBigInteger('original_price_kobo')->nullable();
            $table->unsignedInteger('target_quantity');
            $table->dateTime('closes_at');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
