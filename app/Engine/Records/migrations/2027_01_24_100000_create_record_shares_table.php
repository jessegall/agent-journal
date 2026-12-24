<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps with whom a record is shared: an agent, or everybody who works in a project.
     */
    public function up(): void
    {
        Schema::create('record_shares', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('record_type', 32);
            $table->string('record_id', 26);
            $table->string('audience_type', 16);
            $table->string('audience_id', 64);

            $table->timestampsTz();
            $table->unique(['record_type', 'record_id', 'audience_type', 'audience_id']);
            $table->index(['audience_type', 'audience_id', 'record_type']);
        });
    }
};
