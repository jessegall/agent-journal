<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps which occurrence a notification is about, so each recipient is notified of it once.
 */
return new #[RunsBesideOldVersion('Adds an empty column, and makes its unique index online.')] class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->string('occurrence')->nullable();
        });

        Schema::table('notifications', static function (Blueprint $table): void {
            $table->unique(['recipient', 'occurrence'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->dropUnique(['recipient', 'occurrence']);
            $table->dropColumn('occurrence');
        });
    }
};
