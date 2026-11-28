<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_agreements', function (Blueprint $table) {
            $table->id();

            $table->string('instrument_type', 30);
            // equity_round | loan_offer

            $table->unsignedBigInteger('instrument_id');
            $table->unsignedInteger('version')->default(1);

            $table->string('title');
            $table->longText('body');

            // SHA-256 hash of the exact agreement body
            $table->char('content_hash', 64);

            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->unique([
                'instrument_type',
                'instrument_id',
                'version',
            ], 'agreement_instrument_version_unique');

            $table->index([
                'instrument_type',
                'instrument_id',
                'is_active',
            ], 'agreement_active_lookup');
        });

        Schema::create('investment_agreement_signatures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('investment_agreement_id')
                ->constrained('investment_agreements')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('signed_name');

            // Private storage path, not a public URL
            $table->string('signature_path');

            // Snapshot of the agreement hash at signing
            $table->char('agreement_hash', 64);

            $table->timestamp('signed_at');

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            $table->unique([
                'investment_agreement_id',
                'user_id',
            ], 'agreement_signature_user_unique');

            $table->index(['user_id', 'signed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_agreement_signatures');
        Schema::dropIfExists('investment_agreements');
    }
};
