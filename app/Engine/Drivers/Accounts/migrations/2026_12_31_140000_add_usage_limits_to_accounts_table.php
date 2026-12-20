<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an account the name of its subscription and how much of each limit of it is used.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('subscription', 64)->nullable();

            $table->jsonb('usage_limits')->default('[]');
        });
    }
};
