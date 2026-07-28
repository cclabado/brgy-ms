<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->string('document_category')->default('Certificate')->after('type')->index();
        });

        DB::table('certificates')
            ->whereIn('type', ['Barangay Clearance', 'Business Clearance'])
            ->update(['document_category' => 'Clearance']);
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $table) => $table->dropColumn('document_category'));
    }
};
