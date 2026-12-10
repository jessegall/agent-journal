<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\RecordUserHeartbeat\RecordUserHeartbeatCommand;
use App\Deprecated\Sessions\Models\UserPresence;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A signed-in user's page beats, and however often it beats the user keeps one presence with the time of the last.
 */
#[TestsCommand(RecordUserHeartbeatCommand::class)]
final class RecordUserHeartbeatTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_beats_keep_one_presence_for_the_user(): void
    {
        $this->journal->owner();
        $this->journal->run(new RecordUserHeartbeatCommand());
        $this->journal->run(new RecordUserHeartbeatCommand());

        $presence = UserPresence::query()->sole();
        $this->assertSame($this->journal->ownerUser()->id, $presence->user_id);
        $this->assertNotNull($presence->last_heartbeat_at);
    }
}
