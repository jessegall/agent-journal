<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Drivers\DriverKey;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartAgentChat\StartAgentChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner starts a new agent on an account and model of a driver, and a chat with it, as one action.
 */
#[TestsRoute('POST', 'chat.start-agent')]
final class StartAgentChatControllerStartAgentPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $account = $journal->owner()->createAccount('Work');

        return RouteCall::as(Caller::User)
            ->payload([
                'title' => 'Writer',
                'driver' => 'claude',
                'accountId' => $account->id,
                'model' => 'sonnet',
                'effort' => 'medium',
                'profileKey' => 'agent',
            ])
            ->reply(StartAgentChatCommand::class, RecordIdentity::read(new Inbox()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(StartAgentChatCommand::class, [
                'start' => new StartAgentChatInput(DriverKey::fromString('claude'), $account->id, 'sonnet', 'medium', StartProfileKey::fromString('agent'), title: 'Writer'),
            ]);
    }
}
