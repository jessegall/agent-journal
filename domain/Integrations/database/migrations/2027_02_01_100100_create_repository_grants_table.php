<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The repositories a user lets the agents of somebody else reach with their account: in one chat, or in every chat that
 * has it on its list when the chat is left out. One without a name stands for every repository of the owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repository_grants', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();
            $table->foreignUlid('inbox_id')->nullable()->constrained('inboxes')->cascadeOnDelete();
            $table->string('host');
            $table->string('owner');
            $table->string('name')->nullable();
            $table->timestampsTz();

            $table->unique(['account_id', 'inbox_id', 'host', 'owner', 'name'])->nullsNotDistinct();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repository_grants');
    }
};
