<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_hook_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // One run per hook, account and generation: a fact delivered again finds the run made first.
            $table->char('run_key', 64)->unique();
            $table->string('module', 64);
            $table->string('script', 64);
            $table->foreignUlid('account_id')->constrained('integration_accounts')->restrictOnDelete();
            $table->string('status', 16);
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_hook_runs');
    }
};
