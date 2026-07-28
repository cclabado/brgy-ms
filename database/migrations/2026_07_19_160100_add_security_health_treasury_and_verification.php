<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->text('birth_date')->change();
            $table->text('contact_number')->nullable()->change();
            $table->text('is_senior')->change();
            $table->text('is_pwd')->change();
        });

        DB::table('residents')->orderBy('id')->each(function ($resident) {
            DB::table('residents')->where('id', $resident->id)->update([
                'birth_date' => Crypt::encryptString((string) $resident->birth_date),
                'contact_number' => $resident->contact_number ? Crypt::encryptString($resident->contact_number) : null,
                'is_senior' => Crypt::encryptString($resident->is_senior ? 'true' : 'false'),
                'is_pwd' => Crypt::encryptString($resident->is_pwd ? 'true' : 'false'),
            ]);
        });

        Schema::create('fee_collections', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no')->unique();
            $table->foreignId('certificate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payer_name');
            $table->string('fee_type');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['Cash', 'GCash', 'Bank Transfer'])->default('Cash');
            $table->date('collected_at');
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('blood_type')->nullable();
            $table->text('medical_conditions')->nullable();
            $table->text('allergies')->nullable();
            $table->text('pregnancy_status')->nullable();
            $table->text('immunization_status')->nullable();
            $table->text('medical_notes')->nullable();
            $table->date('last_checkup_at')->nullable();
            $table->timestamps();
        });

        Schema::create('nutrition_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->date('measured_at');
            $table->decimal('weight_kg', 6, 2);
            $table->decimal('height_cm', 6, 2);
            $table->decimal('bmi', 5, 2)->nullable();
            $table->text('classification')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->uuid('verification_token')->nullable()->unique()->after('control_no');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
        });

        DB::table('certificates')->whereNull('verification_token')->orderBy('id')->each(
            fn ($certificate) => DB::table('certificates')->where('id', $certificate->id)->update(['verification_token' => (string) Str::uuid()])
        );

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->morphs('messageable');
            $table->text('recipient');
            $table->text('message');
            $table->enum('status', ['Queued', 'Sent', 'Failed', 'Skipped'])->default('Queued');
            $table->string('provider_reference')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('issued_by');
            $table->dropColumn(['verification_token', 'verified_at']);
        });
        Schema::dropIfExists('nutrition_records');
        Schema::dropIfExists('health_profiles');
        Schema::dropIfExists('fee_collections');
    }
};
