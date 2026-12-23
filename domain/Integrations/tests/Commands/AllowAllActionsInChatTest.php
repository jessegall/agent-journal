<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\AllowAllActionsInChat\AllowAllActionsInChatCommand;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AllowAllActionsInChatCommand::class)]
final class AllowAllActionsInChatTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_the_owner_allows_everything_in_one_chat_only(): void
    {
        $account = $this->preparedChange()->account;

        $this->dispatch(new AllowAllActionsInChatCommand($account->id, $this->chatId));

        $this->assertTrue($account->fresh()->allowsAllIn([$this->chatId]));
        $this->assertFalse($account->fresh()->allowsAllIn(['another-chat']));
    }
}
