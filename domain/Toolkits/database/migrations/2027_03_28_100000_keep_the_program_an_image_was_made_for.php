<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps for which agent and program an image was made, who allowed it and whether its news is still to come.
 */
return new #[RunsBesideOldVersion('Adds empty columns, and makes their unique index online.')] class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->string('program_actor_id', 64)->nullable();
            $table->string('program_key', 120)->nullable();
            $table->string('program_driver', 64)->nullable();
            $table->string('program_allowed_by', 64)->nullable();
            $table->boolean('is_program_awaited')->default(false);
        });

        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->unique(['program_actor_id', 'program_key'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->dropUnique(['program_actor_id', 'program_key']);
            $table->dropColumn([
                'program_actor_id',
                'program_key',
                'program_driver',
                'program_allowed_by',
                'is_program_awaited',
            ]);
        });
    }
};
