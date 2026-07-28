<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('business_permits', function (Blueprint $table) {
            $table->id();
            $table->string('permit_no')->unique();
            $table->uuid('verification_token')->unique();
            $table->foreignId('owner_resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('owner_name');
            $table->text('owner_contact')->nullable();
            $table->string('business_name');
            $table->string('business_type');
            $table->string('registration_no')->nullable();
            $table->string('business_address');
            $table->decimal('capital_investment', 14, 2)->nullable();
            $table->unsignedInteger('employee_count')->default(0);
            $table->date('application_date');
            $table->date('inspection_date')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->decimal('fee_amount', 12, 2)->default(500);
            $table->enum('payment_status', ['Unpaid', 'Paid', 'Waived'])->default('Unpaid');
            $table->string('official_receipt_no')->nullable();
            $table->enum('status', ['Pending', 'For Inspection', 'Approved', 'Released', 'Rejected', 'Expired'])->default('Pending');
            $table->text('conditions')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'payment_status']);
            $table->index('valid_until');
        });

        Schema::table('fee_collections', function (Blueprint $table) {
            $table->foreignId('business_permit_id')->nullable()->after('certificate_id')->unique()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', fn (Blueprint $table) => $table->dropConstrainedForeignId('business_permit_id'));
        Schema::dropIfExists('business_permits');
    }
};
