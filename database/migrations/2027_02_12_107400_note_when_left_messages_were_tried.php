<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_outbox', function (Blueprint $table): void {
            $table->timestamp('tried_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bus_outbox', function (Blueprint $table): void {
            $table->dropColumn('tried_at');
        });
    }
};
