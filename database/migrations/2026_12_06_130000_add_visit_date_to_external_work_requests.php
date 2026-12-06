<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_work_requests', function (Blueprint $table) {
            $table->date('visit_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('external_work_requests', function (Blueprint $table) {
            $table->dropColumn('visit_date');
        });
    }
};
