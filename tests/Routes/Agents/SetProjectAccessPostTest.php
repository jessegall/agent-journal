<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\SetProjectAccess\SetProjectAccessCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Values\AgentProjectReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

#[TestsRoute('POST', 'agents.project.access')]
final class SetProjectAccessPostTest extends GuardedRouteEntryTestCase
{
    public function test_off_names_its_project_and_no_place_and_a_grant_names_its_place(): void
    {
        $agent = $this->journal->owner()->idleAgent('Main')->agentCalled('Main');
        $this->journal->recordCommands();
        $place = 'installation:'.Str::ulid().':direct';

        foreach ([
            ['access' => 'off'],
            ['access' => 'off', 'project' => (string) Str::ulid(), 'place' => $place],
            ['access' => 'read_only'],
            ['access' => 'everything', 'place' => $place],
        ] as $invalid) {
            $this->journal->jsonRoute('POST', 'agents.project.access', ['agent' => $agent->id], payload: [
                'seenRevision' => 0,
                ...$invalid,
            ])->assertUnprocessable();
        }

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->idleAgent('Main')->agentCalled('Main');
        $project = TestProjects::local()->id;

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['seenRevision' => 0, 'project' => $project, 'access' => 'off'])
            ->reply(SetProjectAccessCommand::class, new AgentProjectReceipt(
                $agent->id,
                $project,
                ProjectAccessSetting::Off,
                ProjectAccessSetting::Writable,
                AgentProjectOutcome::Stopping,
                false,
            ))
            ->expects(SetProjectAccessCommand::class);
    }
}
