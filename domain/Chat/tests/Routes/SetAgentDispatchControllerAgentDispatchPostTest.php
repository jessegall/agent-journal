<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Agents\Enums\DispatchSetting;
use Domain\Chat\ChatDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner switches an agent's driver subagents on from its menu: the request reaches the setting command with the
 * agent, the setting and the value.
 */
#[TestsRoute('POST', 'chat.agent-dispatch')]
final class SetAgentDispatchControllerAgentDispatchPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->idleAgent('Lead')->agentCalled('Lead');

        return RouteCall::as(Caller::User)
            ->payload(['agentId' => $agent->id, 'setting' => 'native', 'isEnabled' => true])
            ->expects(SetAgentDispatchCommand::class, [
                'agentId' => $agent->id,
                'setting' => DispatchSetting::Native,
                'isEnabled' => true,
            ]);
    }
}
