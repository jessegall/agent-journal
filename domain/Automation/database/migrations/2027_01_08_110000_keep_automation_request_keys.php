<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Keeps one automation per creation request in a maker's home. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('request_key', 100)->nullable();
            $table->unique(['actor_id', 'place', 'request_key']);
        });
    }
};
