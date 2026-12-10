<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\RemoveChat\RemoveChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.remove')]
final class RemoveChatControllerRemovePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->idleAgent('Writer');
        $chat = $journal->asOwner(new StartChatCommand([
            $journal->actorCalled('Owner'),
            $journal->actorCalled('Writer'),
        ]))->get()->id;

        return RouteCall::as(Caller::User)
            ->payload(['inboxId' => $chat])
            ->expects(RemoveChatCommand::class, ['inboxId' => $chat]);
    }
}
