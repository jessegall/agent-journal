<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an agent and its subagents wrote each other: the job, the messages both ways, the reports and an end without one.
 */
return new class extends Migration
{
    /**
     * Creates the subagent_messages table.
     */
    public function up(): void
    {
        Schema::create('subagent_messages', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('agent_id', 64)->index();
            $table->string('message_id', 64)->nullable()->unique();

            $table->string('type', 16);
            $table->boolean('is_by_subagent');
            $table->text('title')->nullable();
            $table->text('body')->nullable();
            $table->unsignedInteger('minutes');

            $table->timestampsTz();
        });
    }
};
