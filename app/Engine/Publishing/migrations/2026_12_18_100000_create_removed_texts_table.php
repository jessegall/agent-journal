<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the removed_texts table: which text of the agents' files was removed, and by whom.
     */
    public function up(): void
    {
        Schema::create('removed_texts', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->text('key')->index();
            $table->ulid('actor_id');

            $table->timestampsTz();
        });
    }
};
