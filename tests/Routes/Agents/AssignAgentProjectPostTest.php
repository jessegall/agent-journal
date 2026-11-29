<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\AssignAgentProject\AssignAgentProjectCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Values\AgentProjectReceipt;
use App\Values\ProjectOwner;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'agents.project.assign')]
final class AssignAgentProjectPostTest extends GuardedRouteEntryTestCase
{
    public function test_a_withdrawal_requires_a_waiting_change_and_excludes_a_place(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');
        $this->journal->recordCommands();

        foreach ([['seenChange' => 'none'], ['place' => 'installation:'.Str::ulid().':direct']] as $invalid) {
            $this->journal->jsonRoute('POST', 'agents.project.assign', ['agent' => $agent->id], payload: [
                'withdraw' => '1',
                'seenRevision' => 0,
                'seenChange' => (string) Str::ulid(),
                ...$invalid,
            ])->assertUnprocessable();
        }

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->idleAgent('Main')->agentCalled('Main');
        $change = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['seenRevision' => 0, 'seenChange' => $change, 'withdraw' => '1'])
            ->reply(AssignAgentProjectCommand::class, new AgentProjectReceipt(
                $agent->id,
                $agent->projectOwner(),
                AgentProjectOutcome::Cancelled,
                false,
                ProjectOwner::global(),
            ))
            ->expects(AssignAgentProjectCommand::class);
    }
}
