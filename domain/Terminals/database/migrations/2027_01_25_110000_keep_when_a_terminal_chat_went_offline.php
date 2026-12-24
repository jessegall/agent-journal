<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds when a chat went offline; for the chats that are offline now, that is the last time they changed.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->timestampTz('offline_since')->nullable();
        });

        DB::table('terminal_chats')->where('is_connected', false)->update(['offline_since' => DB::raw('updated_at')]);
    }
};
