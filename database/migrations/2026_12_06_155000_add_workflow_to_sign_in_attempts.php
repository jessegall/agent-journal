<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sign_in_attempts', function (Blueprint $table): void {
            $table->foreignUlid('container_run_id')->nullable()->constrained('workflows');
            $table->string('observation_digest')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sign_in_attempts', function (Blueprint $table): void {
            $table->dropForeign(['container_run_id']);
            $table->dropColumn(['container_run_id', 'observation_digest']);
        });
    }
};
