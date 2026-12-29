<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps that a user picked an agent's account or model, so the journal does not move it by itself.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->boolean('is_choice_by_hand')->default(false);
        });
    }
};
