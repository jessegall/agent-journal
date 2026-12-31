<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Keeps which account a sign-in renews, how one was refused, and since when a provider keeps an account waiting.
     */
    public function up(): void
    {
        Schema::table('account_logins', static function (Blueprint $table): void {
            $table->ulid('account_id')->nullable();
            $table->string('failure_type', 20)->nullable();
            $table->index('account_id')->online();
        });

        Schema::table('accounts', static function (Blueprint $table): void {
            $table->timestampTz('provider_busy_at')->nullable();
        });
    }
};
