<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each profile the keys of the pieces of instructions its agents do not get.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->json('excluded_instructions')->default('[]');
        });
    }
};
