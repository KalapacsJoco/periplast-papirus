<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->string('purpose_type')->nullable();
            $table->foreignId('machine_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('mould_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('supplier_source')->nullable();
        });

        Schema::table('supply_request_events', function (Blueprint $table) {
            $table->string('purpose_type')->nullable();
            $table->text('purpose_details')->nullable();
            $table->string('supplier_source')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('supply_request_events', function (Blueprint $table) {
            $table->dropColumn(['purpose_type', 'purpose_details', 'supplier_source']);
        });

        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('machine_id');
            $table->dropConstrainedForeignId('mould_id');
            $table->dropColumn(['purpose_type', 'supplier_source']);
        });
    }
};
