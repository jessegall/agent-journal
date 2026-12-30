<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the child agents of every chat read outside their folder; a user can still keep them in it.
 */
return new #[RunsBesideOldVersion('The column stays; only what it holds changes.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_settings', static function (Blueprint $table): void {
            $table->boolean('lets_read_outside')->default(true)->change();
        });

        DB::table('chat_settings')->update(['lets_read_outside' => true]);
    }

    public function down(): void
    {
        Schema::table('chat_settings', static function (Blueprint $table): void {
            $table->boolean('lets_read_outside')->default(false)->change();
        });
    }
};
