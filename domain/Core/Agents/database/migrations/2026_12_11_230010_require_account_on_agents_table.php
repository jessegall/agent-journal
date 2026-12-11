<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Makes every agent's account required.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->string('account_id', 26)->nullable(false)->change();
        });
    }
};
