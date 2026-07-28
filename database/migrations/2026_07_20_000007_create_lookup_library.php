<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lookup_options', function (Blueprint $table) {
            $table->id();
            $table->string('group_key');
            $table->string('value');
            $table->string('label');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['group_key', 'value']);
            $table->index(['group_key', 'is_active', 'sort_order']);
        });

        Schema::table('residents', function (Blueprint $table) { $table->string('sex')->change(); $table->string('status')->default('Active')->change(); });
        Schema::table('households', fn (Blueprint $table) => $table->string('status')->default('Active')->change());
        Schema::table('blotters', function (Blueprint $table) { $table->string('priority')->default('Medium')->change(); $table->string('status')->default('Filed')->change(); });
        Schema::table('certificates', fn (Blueprint $table) => $table->string('status')->default('Pending')->change());
        Schema::table('fee_collections', fn (Blueprint $table) => $table->string('payment_method')->default('Cash')->change());
        Schema::table('incident_reports', function (Blueprint $table) { $table->string('severity')->default('Medium')->change(); $table->string('status')->default('Reported')->change(); });
        Schema::table('complaints', function (Blueprint $table) { $table->string('intake_channel')->default('Walk-in')->change(); $table->string('priority')->default('Medium')->change(); $table->string('status')->default('Received')->change(); });
        Schema::table('business_permits', function (Blueprint $table) { $table->string('payment_status')->default('Unpaid')->change(); $table->string('status')->default('Pending')->change(); });
        Schema::table('barangay_officials', fn (Blueprint $table) => $table->string('status')->default('Active')->change());
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_options');
    }
};
