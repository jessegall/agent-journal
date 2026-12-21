<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Adds the actor who made a request, when known. */
    public function up(): void
    {
        Schema::table('request_log_entries', function (Blueprint $table): void {
            $table->ulid('actor_id')->nullable();
        });
    }
};
