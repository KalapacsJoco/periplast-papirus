<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility_maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('frequency');
            $table->date('first_due_date');
            $table->date('next_due_date')->nullable()->index();
            $table->json('assignee_ids');
            $table->unsignedInteger('next_assignee_index')->default(0);
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('facility_maintenance_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('facility_maintenance_plans')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assignee_name');
            $table->string('status')->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->timestamps();
            $table->unique(['plan_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_maintenance_occurrences');
        Schema::dropIfExists('facility_maintenance_plans');
    }
};
