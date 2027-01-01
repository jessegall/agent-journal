<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps since when the provider refuses the sign-in of an account.
     */
    public function up(): void
    {
        Schema::table('accounts', static function (Blueprint $table): void {
            $table->timestampTz('sign_in_refused_at')->nullable();
        });
    }
};
