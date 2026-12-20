<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_partners', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('type')->default('EXTERNAL');
            $table->string('code')->unique();
            $table->boolean('active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('referral_partner_id')->nullable()->after('source')->constrained('referral_partners')->nullOnDelete();
            $table->string('referral_code')->nullable()->after('referral_partner_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referral_partner_id');
            $table->dropColumn('referral_code');
        });
        Schema::dropIfExists('referral_partners');
    }
};
