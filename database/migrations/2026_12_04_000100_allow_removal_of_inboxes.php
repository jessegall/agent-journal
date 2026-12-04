<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->boolean('is_hidden_from_chat')->default(false);
        });

        Schema::table('inboxes', function (Blueprint $table): void {
            $table->boolean('is_removing')->default(false);
        });

        $this->setDeleteActions('cascade', 'set null');
    }

    public function down(): void
    {
        $this->setDeleteActions('restrict', 'restrict');

        Schema::table('inboxes', fn (Blueprint $table) => $table->dropColumn('is_removing'));
        Schema::table('agents', fn (Blueprint $table) => $table->dropColumn('is_hidden_from_chat'));
    }

    private function setDeleteActions(string $owned, string $repliedTo): void
    {
        Schema::table('messages', function (Blueprint $table) use ($owned, $repliedTo): void {
            $table->dropForeign(['inbox_id']);
            $table->dropForeign(['target_message_id']);
            $table->foreign('inbox_id')->references('id')->on('inboxes')->onDelete($owned);
            $table->foreign('target_message_id')->references('id')->on('messages')->onDelete($repliedTo);
        });
        Schema::table('inbox_members', function (Blueprint $table) use ($owned): void {
            $table->dropForeign(['inbox_id']);
            $table->foreign('inbox_id')->references('id')->on('inboxes')->onDelete($owned);
        });
        Schema::table('message_handlings', function (Blueprint $table) use ($owned): void {
            $table->dropForeign(['message_id']);
            $table->foreign('message_id')->references('id')->on('messages')->onDelete($owned);
        });
    }
};
