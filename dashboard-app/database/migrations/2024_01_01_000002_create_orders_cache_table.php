<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders_cache', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('remote_id')->unique(); // ID from orders-service
            $table->unsignedBigInteger('user_id');
            $table->string('product');
            $table->decimal('total', 10, 2);
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders_cache');
    }
};
