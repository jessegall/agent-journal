<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps what a starting sign-in waits for, so its page can say so.
     */
    public function up(): void
    {
        Schema::table('account_logins', static function (Blueprint $table): void {
            $table->string('waits_for', 20)->nullable();
        });
    }
};
