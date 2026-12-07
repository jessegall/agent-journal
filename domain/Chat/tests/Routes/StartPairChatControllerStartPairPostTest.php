<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Inboxes\Models\Inbox;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
