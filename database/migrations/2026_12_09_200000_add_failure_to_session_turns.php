<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->string('failure_category', 32)->nullable();
            $table->string('failure_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropColumn(['failure_category', 'failure_reason']);
        });
    }
};
