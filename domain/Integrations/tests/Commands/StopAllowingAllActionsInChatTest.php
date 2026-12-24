<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\AllowAllActionsInChat\AllowAllActionsInChatCommand;
use Domain\Integrations\Commands\StopAllowingAllActionsInChat\StopAllowingAllActionsInChatCommand;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StopAllowingAllActionsInChatCommand::class)]
final class StopAllowingAllActionsInChatTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_the_owner_is_requested_again_after_taking_the_permission_back(): void
    {
        $account = $this->preparedChange()->account;

        $this->dispatch(new AllowAllActionsInChatCommand($this->serviceOf($account)->id, $this->chatId));

        $this->dispatch(new StopAllowingAllActionsInChatCommand($this->serviceOf($account)->id, $this->chatId));

        $this->assertFalse($this->serviceOf($account)->allowsAllIn(new TurnChats([$this->chatId])));
    }
}
