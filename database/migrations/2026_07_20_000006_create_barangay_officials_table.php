<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barangay_officials', function (Blueprint $table) {
            $table->id();
            $table->string('official_no')->unique();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name');
            $table->text('contact_number')->nullable();
            $table->string('email')->nullable();
            $table->string('position');
            $table->string('committee')->nullable();
            $table->date('term_start');
            $table->date('term_end');
            $table->enum('status', ['Active', 'Inactive', 'Suspended', 'Term Ended'])->default('Active');
            $table->unsignedInteger('sort_order')->default(100);
            $table->text('responsibilities')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['status', 'position']);
            $table->index(['term_start', 'term_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangay_officials');
    }
};
