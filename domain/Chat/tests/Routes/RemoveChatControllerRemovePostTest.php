<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\RemoveChat\RemoveChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
