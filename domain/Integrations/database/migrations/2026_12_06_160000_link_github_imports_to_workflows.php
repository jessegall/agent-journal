<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('github_imports', function (Blueprint $table): void {
            $table->foreignUlid('clone_run_id')->nullable()->constrained('workflows');
            $table->ulid('credential_generation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('github_imports', function (Blueprint $table): void {
            $table->dropForeign(['clone_run_id']);
            $table->dropColumn(['clone_run_id', 'credential_generation']);
        });
    }
};
