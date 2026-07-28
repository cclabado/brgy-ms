<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_no')->unique();
            $table->foreignId('complainant_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('complainant_name');
            $table->text('complainant_contact')->nullable();
            $table->string('respondent_name');
            $table->date('filed_at');
            $table->string('category');
            $table->string('location');
            $table->text('narrative');
            $table->text('desired_action')->nullable();
            $table->enum('intake_channel', ['Walk-in', 'Phone', 'Online', 'Referral'])->default('Walk-in');
            $table->enum('priority', ['Low', 'Medium', 'High'])->default('Medium');
            $table->enum('status', ['Received', 'For Assessment', 'Scheduled', 'Mediated', 'Endorsed', 'Resolved', 'Dismissed'])->default('Received');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('blotter_id')->nullable()->unique()->constrained('blotters')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'priority']);
            $table->index('filed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
