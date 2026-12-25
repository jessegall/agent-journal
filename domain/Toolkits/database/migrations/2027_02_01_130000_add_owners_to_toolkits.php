<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every toolkit and image the actor it belongs to: for those that stand there the owner the journal has
     * longest, and nobody for what the journal ships.
     */
    public function up(): void
    {
        foreach (['toolkit_entries', 'toolkit_images'] as $table) {
            Schema::table($table, static function (Blueprint $columns): void {
                $columns->string('actor_id', 64)->nullable();
            });
        }

        $ownerId = DB::table('users')
            ->orderByDesc('is_owner')
            ->orderBy('created_at')
            ->orderBy('id')
            ->value('id');

        DB::table('toolkit_entries')->where('origin', 'local')->update(['actor_id' => $ownerId]);
        DB::table('toolkit_images')->update(['actor_id' => $ownerId]);
    }
};
