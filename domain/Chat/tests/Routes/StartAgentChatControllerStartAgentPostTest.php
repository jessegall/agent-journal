<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartAgentChat\StartAgentChatCommand;
use Domain\Chat\Dtos\StartAgentChatInput;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
            ->reply(StartAgentChatCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartAgentChatCommand::class, [
                'start' => new StartAgentChatInput(new AgentStartConfiguration(DriverKey::fromString('claude'), $account->id, 'sonnet', 'medium', ProfileKey::fromString('agent')), title: 'Writer'),
            ]);
    }
}
