<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actors', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
        });

        Schema::create('planted_things', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('run_id');
        });

        Schema::create('planted_notes', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('holder_actor_id', 64);
            $table->string('planted_thing_id', 26);
            $table->string('record_type');
            $table->string('record_id', 26);
            $table->string('reply_run_id', 26);
            $table->string('actor_id', 64);
            $table->string('provider_session_id', 128);
            $table->string('remote_id', 26);
            $table->string('looped_actor_id', 64);
            $table->string('stated_actor_id', 64);
        });
    }
};
