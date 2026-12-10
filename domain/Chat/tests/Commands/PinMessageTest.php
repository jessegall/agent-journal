<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Records\Exceptions\RecordUnavailable;
use Domain\Chat\Commands\PinMessage\PinMessageCommand;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Tests\Support\OpensTeamInboxMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A pin is its owner's alone, one per message and inbox, made only on a message the owner can read.
 */
#[TestsCommand(PinMessageCommand::class)]
final class PinMessageTest extends TestCase
{
    use CommitsHookRecords;
    use OpensTeamInboxMessage;

    private const array TABLES = [
        'users',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'messages',
        'message_pins',
    ];

    public function test_pinning_twice_keeps_one_pin_and_leaves_other_pins_alone(): void
    {
        $this->asAgent($this->builder);
        $this->pin();
        $this->pin();

        $messagePin = MessagePin::query()->withoutGlobalScopes()->count();
        $this->assertSame(1, $messagePin);
    }

    public function test_a_message_the_asker_cannot_read_is_refused(): void
    {
        $this->asAgent($this->reviewer);

        $this->expectException(RecordUnavailable::class);

        $this->pin();
    }

    private function pin(): void
    {
        $this->journal->run(new PinMessageCommand($this->team->id, $this->messageId));
    }
}
