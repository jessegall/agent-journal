<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Models\Agents\Agent;
use App\Projects\Values\NoProject;
use App\Sessions\Contracts\AgentResolver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Core creates helper agents through CreateAgentCommand, and refuses a blank name.
 */
#[TestsCommand(CreateAgentCommand::class)]
final class CreateAgentTest extends TestCase
{
    use RefreshHookDatabase;

    private const string NAME_REQUIRED = 'name: The name field is required.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_read_only_and_a_writing_helper_are_created_and_read_through_the_agent_reader(): void
    {
        $workspace = $this->localWorkspace();
        $resolver = $this->journal->run(new CreateAgentCommand('Researcher', 'read-only-helper', $workspace))->id;
        $writer = $this->journal->run(new CreateAgentCommand('Builder', 'writing-helper', $workspace))->id;
        $labels = $this->app->make(AgentResolver::class)->labelsFor([$resolver, $writer]);

        $this->assertSame(['Researcher', 'Builder'], [$labels[$resolver]->name, $labels[$writer]->name]);
        $this->assertSame(
            ['read-only-helper', 'writing-helper'],
            [Agent::query()->findOrFail($resolver)->profile_key, Agent::query()->findOrFail($writer)->profile_key],
        );
    }

    public function test_an_agent_can_be_created_without_a_project(): void
    {
        $command = new CreateAgentCommand('Independent', 'main-agent', new NoProject());
        $actor = $this->journal->run($command);
        $agent = Agent::query()->findOrFail($actor->id);

        $this->assertTrue($command->owner()->isGlobal());
        $this->assertTrue($agent->projectOwner()->isGlobal());
        $this->assertTrue($agent->chosenWorkspace()->isEmpty());
        $this->assertNull($agent->project_id);
        $this->assertNull($agent->environment_id);
        $this->assertNull($agent->source_type);
        $this->assertNull($agent->source_id);
        $this->assertNull($agent->workspace_mode);
    }

    public function test_a_blank_name_is_refused_naming_it_and_no_agent_exists(): void
    {
        $agents = Agent::query()->count();

        $this->assertThrows(
            fn () => $this->journal->run(new CreateAgentCommand('   ', 'writing-helper', $this->localWorkspace())),
            CommandInputInvalid::class,
            self::NAME_REQUIRED,
        );
        $this->assertSame($agents, Agent::query()->count());
    }
}
