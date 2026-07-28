<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('incident_no')->unique();
            $table->foreignId('reporter_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('reporter_name');
            $table->text('reporter_contact')->nullable();
            $table->dateTime('occurred_at');
            $table->string('incident_type');
            $table->string('location');
            $table->text('description');
            $table->text('involved_parties')->nullable();
            $table->text('witnesses')->nullable();
            $table->enum('severity', ['Low', 'Medium', 'High', 'Critical'])->default('Medium');
            $table->enum('status', ['Reported', 'Under Review', 'Responding', 'Resolved', 'Closed'])->default('Reported');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('actions_taken')->nullable();
            $table->text('resolution')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'severity']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_reports');
    }
};
