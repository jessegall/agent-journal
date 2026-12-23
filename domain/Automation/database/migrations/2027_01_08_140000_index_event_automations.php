<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Keeps the index of event rules and the subject of admitted event runs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('event_key', 80)->nullable();
            $table->index(['place', 'event_key', 'status']);
        });

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->string('event_subject', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->dropColumn('event_subject');
        });

        Schema::table('automations', static function (Blueprint $table): void {
            $table->dropIndex(['place', 'event_key', 'status']);
            $table->dropColumn('event_key');
        });
    }
};
