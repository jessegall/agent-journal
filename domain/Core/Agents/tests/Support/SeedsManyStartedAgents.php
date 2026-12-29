<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Gives a chat more started agents than one query may read.
 */
trait SeedsManyStartedAgents
{
    /**
     * Has the agent start six hundred others in the chat, all long done.
     */
    #[WritesRecords('more agents than a test has time to start one by one')]
    protected function startManyAgentsIn(string $inboxId, Agent $parent): void
    {
        $from = (int) Agent::query()->max('number');
        $rows = [];

        foreach (range(1, 600) as $offset) {
            $rows[] = [
                ...$parent->getRawOriginal(),
                'id' => strtolower((string) Str::ulid()),
                'actor_id' => strtolower((string) Str::ulid()),
                'number' => $from + $offset,
                'parent_id' => $parent->id,
                'origin_subject' => InboxSubject::of($inboxId),
                'native_key' => null,
            ];
        }

        DB::table('agents')->insert($rows);
    }
}
