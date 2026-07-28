<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->string('resident_no')->unique();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birth_date');
            $table->enum('sex', ['Male', 'Female']);
            $table->string('civil_status')->default('Single');
            $table->string('purok');
            $table->string('address');
            $table->string('contact_number')->nullable();
            $table->string('occupation')->nullable();
            $table->boolean('is_voter')->default(false);
            $table->boolean('is_senior')->default(false);
            $table->boolean('is_pwd')->default(false);
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });

        Schema::create('blotters', function (Blueprint $table) {
            $table->id();
            $table->string('case_no')->unique();
            $table->date('incident_date');
            $table->string('complainant');
            $table->string('respondent');
            $table->string('incident_type');
            $table->string('location');
            $table->text('details');
            $table->enum('priority', ['Low', 'Medium', 'High'])->default('Medium');
            $table->enum('status', ['Filed', 'Mediation', 'Resolved', 'Referred'])->default('Filed');
            $table->date('hearing_date')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('control_no')->unique();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('purpose');
            $table->decimal('amount', 10, 2)->default(0);
            $table->enum('status', ['Pending', 'Approved', 'Released', 'Cancelled'])->default('Pending');
            $table->date('requested_at');
            $table->date('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('blotters');
        Schema::dropIfExists('residents');
    }
};
