<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An agent keeps the model its newest run said it runs on, so a list reads no runs.
     */
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->string('reported_model')->nullable();
        });
    }
};
