<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_git_transfer_leases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('import_id')->constrained('project_imports')->restrictOnDelete();
            $table->unsignedInteger('attempt');
            $table->foreignUlid('host_id')->constrained('hosts')->restrictOnDelete();
            $table->foreignUlid('integration_account_id')->constrained('integration_accounts')->restrictOnDelete();
            $table->unsignedInteger('account_generation');
            $table->string('repository', 2048);
            // Only the digest of the job's lease token is kept; the token lives in the transfer's bridge alone.
            $table->char('token_digest', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
            $table->unique(['import_id', 'attempt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_git_transfer_leases');
    }
};
