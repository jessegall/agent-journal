<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\PinMessage\PinMessageCommand;
use Domain\Chat\Dtos\MessageView;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Repositories\Support\MessagePinReader;
use Domain\Chat\Support\Exceptions\MessageMissing;
use Domain\Chat\Tests\Support\OpensTeamInboxMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A pin is its owner's alone, one per message and inbox, made only on a message the owner can read, and
 * listed only while the owner still can: it hides when access goes and comes back with it.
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
        $this->assertSame([$this->messageId], $this->pinnedIds());

        $this->asAgent($this->reviewer);
        $this->assertSame([], $this->pinnedIds());
    }

    public function test_a_message_the_asker_cannot_read_is_refused(): void
    {
        $this->asAgent($this->reviewer);

        $this->expectException(MessageMissing::class);

        $this->pin();
    }

    public function test_a_pin_hides_while_access_is_gone_and_returns_with_it(): void
    {
        $this->asAgent($this->builder);
        $this->pin();

        $this->replaceMember($this->builder[0], $this->reviewer[0]);
        $this->asAgent($this->builder);
        $this->assertSame([], $this->pinnedIds());

        $this->replaceMember($this->reviewer[0], $this->builder[0]);
        $this->asAgent($this->builder);
        $this->assertSame([$this->messageId], $this->pinnedIds());
    }

    private function pin(): void
    {
        $this->journal->run(new PinMessageCommand($this->team->id, $this->messageId));
    }

    /**
     * The ids of the pinned messages the reader shows.
     *
     * @return list<string>
     */
    private function pinnedIds(): array
    {
        return array_map(fn (MessageView $view) => $view->id, $this->app->make(MessagePinReader::class)->pinned());
    }
}
