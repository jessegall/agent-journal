<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\AllowAllActionsInChat\AllowAllActionsInChatCommand;
use Domain\Integrations\Commands\StopAllowingAllActionsInChat\StopAllowingAllActionsInChatCommand;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AllowAllActionsInChatCommand::class)]
#[CommandTest(StopAllowingAllActionsInChatCommand::class)]
final class AllowAllActionsInChatTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_the_owner_allows_everything_in_one_chat_and_takes_that_back(): void
    {
        $account = $this->preparedChange()->account;

        $this->dispatch(new AllowAllActionsInChatCommand($account->id, $this->chatId));

        $this->assertTrue($account->fresh()->allowsAllIn([$this->chatId]));
        $this->assertFalse($account->fresh()->allowsAllIn(['another-chat']));

        $this->dispatch(new StopAllowingAllActionsInChatCommand($account->id, $this->chatId));

        $this->assertFalse($account->fresh()->allowsAllIn([$this->chatId]));
    }
}
