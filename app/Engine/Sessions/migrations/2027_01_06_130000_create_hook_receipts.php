<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the answers the journal gave to hook calls, each under the name the hook script gave its call, so a call
     * sent again after a lost reply gets that same answer and does nothing twice.
     */
    public function up(): void
    {
        Schema::create('hook_receipts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('run_id')->constrained('driver_runs')->cascadeOnDelete();
            $table->string('request_key', 100);
            $table->string('digest', 64);
            $table->text('response');

            $table->timestampTz('created_at')->index();

            $table->unique(['run_id', 'request_key']);
        });
    }
};
