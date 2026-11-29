<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RecordFirstMessageFailure\RecordFirstMessageFailureCommand;
use App\Models\Agents\FirstMessageDelivery;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A new conversation's failed first message is kept with its reason, and a second failure of it keeps the newest
 * reason on the one row.
 */
#[TestsCommand(RecordFirstMessageFailureCommand::class)]
final class RecordFirstMessageFailureTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_failed_first_message_is_kept_once_with_its_newest_reason(): void
    {
        $agent = $this->journal->owner()->idleAgent('Writer')->agentCalled('Writer');
        $chat = $this->journal->sharedInbox('Owner', 'Writer')->sharedInboxOf('Owner', 'Writer');

        $this->journal->asOwner(new RecordFirstMessageFailureCommand($agent->id, $chat->id, 'Fix it.', 'gone'));
        $this->journal->asOwner(new RecordFirstMessageFailureCommand($agent->id, $chat->id, 'Fix it.', 'still gone'));

        $delivery = FirstMessageDelivery::query()->where('agent_id', $agent->id)->sole();
        $this->assertSame(
            [$chat->id, 'Fix it.', 'still gone', null],
            [$delivery->inbox_id, $delivery->body, $delivery->failure, $delivery->retried_at],
        );
    }
}
