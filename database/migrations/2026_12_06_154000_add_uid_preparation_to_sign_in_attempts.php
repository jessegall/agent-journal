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
            $table->foreignUlid('uid_probe_run_id')->nullable()->constrained('workflows');
            $table->unsignedBigInteger('volume_uid')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sign_in_attempts', function (Blueprint $table): void {
            $table->dropForeign(['uid_probe_run_id']);
            $table->dropColumn(['uid_probe_run_id', 'volume_uid']);
        });
    }
};
