<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an account the actor whose own machine it stands for, set only on a local account.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('actor_id', 26)->nullable()->after('provider');

            $table->index(['actor_id', 'provider']);
        });
    }
};
