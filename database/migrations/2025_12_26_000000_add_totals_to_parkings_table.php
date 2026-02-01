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
        Schema::table('parkings', function (Blueprint $table) {
            $table->integer('total_masuk')->default(0)->after('used_slot');
            $table->integer('total_keluar')->default(0)->after('total_masuk');
        });
    }

    /**
     * Run the migrations.
     */
    public function down(): void
    {
        Schema::table('parkings', function (Blueprint $table) {
            $table->dropColumn(['total_masuk', 'total_keluar']);
        });
    }
};
