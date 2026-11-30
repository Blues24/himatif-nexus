<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shop_details', function (Blueprint $table) {
            $table->bigIncrements('shop_detail_id');
            $table->unsignedBigInteger('transaksi_id');
            $table->unsignedBigInteger('produk_id');
            $table->unsignedInteger('quantity');
            $table->decimal('harga_satuan', 15, 2);
            $table->foreign('transaksi_id')->references('transaksi_id')->on('transaksi')->cascadeOnDelete();
            $table->foreign('produk_id')->references('produk_id')->on('produk')->restrictOnDelete();
            $table->index(['transaksi_id', 'produk_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_details');
    }
};
