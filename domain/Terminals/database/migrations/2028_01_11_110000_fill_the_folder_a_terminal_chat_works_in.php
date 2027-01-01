<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new #[RunsBesideOldVersion('Fills a new column the old version never reads.')] class extends Migration
{
    /**
     * Each part commits by itself, so the chats are never locked for long.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        DB::table('terminal_chats')->select('id')->where('is_in_copy', false)->chunkById(500, static function (
            Collection $chats,
        ): void {
            $ids = $chats->pluck('id')->all();
            $places = implode(', ', array_fill(0, count($ids), '?'));

            DB::update("update terminal_chats set linked_folder = driver_runs.working_folder from driver_runs
                where driver_runs.id = terminal_chats.driver_run_id and terminal_chats.linked_folder is null
                and terminal_chats.id in ({$places})", $ids);
        });
    }
};
