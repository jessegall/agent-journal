<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which skills the agents of a profile read first.
     */
    public function up(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->jsonb('skill_ids')->default('[]');
        });
    }
};
