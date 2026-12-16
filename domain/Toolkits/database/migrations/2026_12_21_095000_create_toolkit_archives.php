<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toolkit_archives', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id');
            $table->string('name', 120);
            $table->string('url', 2048);
            $table->string('sha256', 64);
            $table->string('platform', 32);

            $table->jsonb('programs');
            $table->string('status', 16);
            $table->text('problem')->nullable();

            $table->timestampsTz();
            $table->index(['actor_id', 'created_at']);
        });
    }
};
