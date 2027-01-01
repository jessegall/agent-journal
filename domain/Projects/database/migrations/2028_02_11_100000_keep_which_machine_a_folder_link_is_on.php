<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the digest of the mark of the machine a folder link is on, and finds a user's links online.
 */
return new #[RunsBesideOldVersion('Adds an empty column and an index online.')] class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->string('machine_mark', 64)->nullable();
        });

        Schema::table('project_links', static function (Blueprint $table): void {
            $table->index('linked_by_id')->online();
        });
    }

    public function down(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->dropIndex(['linked_by_id']);
            $table->dropColumn('machine_mark');
        });
    }
};
