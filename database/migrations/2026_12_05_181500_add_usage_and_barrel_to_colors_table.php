<?php

use App\Support\ColorUsageSynchronizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->boolean('in_use')->default(false);
            $table->boolean('in_barrel')->default(false);
        });

        app(ColorUsageSynchronizer::class)->sync();
    }

    public function down(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->dropColumn(['in_use', 'in_barrel']);
        });
    }
};
