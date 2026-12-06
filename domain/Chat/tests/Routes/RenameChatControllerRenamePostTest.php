<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\RenameChat\RenameChatCommand;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.rename')]
final class RenameChatControllerRenamePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $chat = $journal->inboxCalled('Owner')->id;

        return RouteCall::as(Caller::User)
            ->parameters(['chat' => $chat])
            ->payload(['name' => 'Write the report'])
            ->expects(RenameChatCommand::class, ['inboxId' => $chat, 'name' => 'Write the report']);
    }
}
