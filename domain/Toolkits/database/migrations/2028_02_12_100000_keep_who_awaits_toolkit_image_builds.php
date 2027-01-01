<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Keeps the build requesters and the providers each one still awaits.
     */
    public function up(): void
    {
        Schema::table('toolkit_builds', static function (Blueprint $table): void {
            $table->jsonb('waiting_actor_ids')->default('[]');
        });

        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->jsonb('build_waits')->default('[]');
        });

        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->index('build_waits', algorithm: 'gin')->online();
        });
    }
};
