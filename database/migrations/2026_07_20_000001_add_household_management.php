<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('household_no')->unique();
            $table->string('purok');
            $table->string('address');
            $table->string('housing_type')->nullable();
            $table->string('tenure_status')->nullable();
            $table->string('water_source')->nullable();
            $table->string('toilet_facility')->nullable();
            $table->boolean('has_electricity')->default(true);
            $table->text('notes')->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->foreignId('household_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('relationship_to_head')->nullable()->after('occupation');
            $table->softDeletes();
        });

        Schema::table('households', function (Blueprint $table) {
            $table->foreignId('head_resident_id')->nullable()->after('household_no')->constrained('residents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('households', fn (Blueprint $table) => $table->dropConstrainedForeignId('head_resident_id'));
        Schema::table('residents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('household_id');
            $table->dropColumn(['relationship_to_head', 'deleted_at']);
        });
        Schema::dropIfExists('households');
    }
};
