<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_no', 50)->nullable()->after('email');
            $table->string('job_title', 100)->nullable()->after('employee_no');
            $table->text('contact_number')->nullable()->after('job_title');
            $table->text('address')->nullable()->after('contact_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['employee_no', 'job_title', 'contact_number', 'address']));
    }
};
