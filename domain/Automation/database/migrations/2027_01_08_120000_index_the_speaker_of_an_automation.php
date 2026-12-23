<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes the word and speaker an enabled automation waits for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->text('said_word')->nullable()->change();
            $table->string('said_actor_id', 64)->nullable();
        });

        DB::table('automations')->whereNotNull('said_word')->update([
            'said_actor_id' => DB::raw('"trigger" ->> \'actorId\''),
        ]);

        Schema::table('automations', static function (Blueprint $table): void {
            $table->dropIndex(['place', 'said_word']);
            $table->index(['place', 'said_word', 'status', 'said_actor_id'], 'automations_waiting_for_words');
        });
    }
};
