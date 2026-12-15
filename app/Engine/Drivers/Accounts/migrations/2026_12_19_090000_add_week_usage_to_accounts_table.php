<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an account the tokens its agents' turns used in the week that starts on its usage week.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->date('usage_week')->nullable()->after('wake_way');

            $table->unsignedBigInteger('used_tokens')->default(0)->after('usage_week');
        });
    }
};
