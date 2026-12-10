<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Inboxes\Models\Inbox;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner starts the chat with an agent the page shows no chat with yet: one StartChatCommand, no first message.
 */
#[TestsRoute('POST', 'chat.start-pair')]
final class StartPairChatControllerStartPairPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->idleAgent('Builder');

        return RouteCall::as(Caller::User)
            ->payload(['agentId' => $journal->agentCalled('Builder')->id])
            ->reply(StartChatCommand::class, RecordIdentity::read(new Inbox()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(StartChatCommand::class, ['title' => null, 'firstMessage' => null]);
    }
}
