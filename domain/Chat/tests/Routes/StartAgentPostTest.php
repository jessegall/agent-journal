<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Commands\StartAgent\StartAgentCommand;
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
 * The owner starts a new agent on an account and model of a driver, and a chat with it.
 */
#[TestsRoute('POST', 'chat.start-agent')]
final class StartAgentPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $account = $journal->owner()->createAccount('Work');
        $agentId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload([
                'name' => 'Writer',
                'driver' => 'claude',
                'accountId' => $account->id,
                'model' => 'sonnet',
                'effort' => 'medium',
                'profileKey' => 'agent',
            ])
            ->reply(StartAgentCommand::class, $agentId)
            ->reply(StartChatCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartAgentCommand::class, [
                'name' => 'Writer',
                'driver' => 'claude',
                'accountId' => $account->id,
                'model' => 'sonnet',
                'effort' => 'medium',
                'profileKey' => 'agent',
            ])
            ->expects(StartChatCommand::class);
    }
}
