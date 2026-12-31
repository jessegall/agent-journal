<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Writes on the waits that are there already in which chat their message stands.
 */
return new #[RunsBesideOldVersion('Fills a new column the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        DB::table('task_waits')
            ->where('type', 'message')
            ->where('is_met', false)
            ->select(['id', 'subject_id'])
            ->chunkById(500, $this->fill(...));
    }

    public function down(): void {}

    /**
     * Writes the chat of each message on the waits for it, one write for each chat.
     *
     * @param  Collection<int, stdClass>  $waits
     */
    private function fill(Collection $waits): void
    {
        $inboxIds = DB::table('messages')->whereIn('id', $waits->pluck('subject_id'))->pluck('inbox_id', 'id');
        $byInbox = $waits->filter(static fn (object $wait): bool => $inboxIds->has($wait->subject_id))
            ->groupBy(static fn (object $wait): string => $inboxIds->get($wait->subject_id));

        foreach ($byInbox as $inboxId => $ofInbox) {
            DB::table('task_waits')->whereIn('id', $ofInbox->pluck('id'))->update(['inbox_id' => $inboxId]);
        }
    }
};
