<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->string('value')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('shipping_amount', 12, 2)->default(0)->after('total_amount');
        });

        // Electronic gift cards are emailed, so they must not be charged shipping
        DB::table('gift_cards')->where('sku', 'like', '%-ELECTRONIC')->update(['shipping_required' => false]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_amount');
        });

        Schema::dropIfExists('settings');
    }
};
