<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the measurements that were added to an account's week, each under a key of its own, so one that is sent
     * again is never counted twice.
     */
    public function up(): void
    {
        Schema::create('account_usage_receipts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('receipt_key', 100);
            $table->unsignedBigInteger('used_tokens');
            $table->timestampTz('measured_at');

            $table->timestampTz('created_at')->index();

            $table->unique(['account_id', 'receipt_key']);
        });
    }
};
