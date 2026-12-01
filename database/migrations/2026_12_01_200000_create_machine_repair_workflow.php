<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->boolean('stops_production');
            $table->string('previous_status');
            $table->text('previous_problem_description')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('repair_description')->nullable();
            $table->unsignedTinyInteger('priority')->nullable();
            $table->string('assigned_role')->nullable();
            $table->timestamps();
            $table->index(['machine_id', 'status']);
        });

        Schema::create('machine_repair_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repaired_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assigned_role');
            $table->text('description');
            $table->unsignedInteger('duration_minutes');
            $table->timestamp('repaired_at');
            $table->boolean('test_passed')->nullable();
            $table->text('test_note')->nullable();
            $table->foreignId('tested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('tested_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_repair_attempts');
        Schema::dropIfExists('machine_issues');
    }
};
