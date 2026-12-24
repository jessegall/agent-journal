<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The GitHub account the agents of each chat work with, which goes once either of the two is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_github_accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->unique()->constrained('inboxes')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();
            $table->timestampsTz();
        });
    }
};
