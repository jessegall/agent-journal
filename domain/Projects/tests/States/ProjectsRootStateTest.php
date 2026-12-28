<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\States;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
use Domain\Projects\States\ProjectsRootState;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Support\ProjectLineReader;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectsRootState::class)]
final class ProjectsRootStateTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use CountsDatabaseQueries;
    use SeedsAgentProjects;

    public function test_the_overview_holds_each_project_with_its_folder(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas, $hermes);

        $this->assertSame(
            [self::currentLine($hermes), self::besideLine($atlas)],
            $this->app->make(ProjectLineReader::class)->linesFor($agent->actorId),
        );
    }

    public function test_the_projects_of_the_lines_are_read_in_one_query(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects(
            $this->readyProject('/projects/one'),
            $this->readyProject('/projects/two'),
            $this->readyProject('/projects/three'),
        );

        $lines = [];

        $queries = $this->queriesOn('projects', function () use ($agent, &$lines): void {
            $lines = $this->app->make(ProjectLineReader::class)->linesFor($agent->actorId);
        });

        $this->assertCount(3, $lines);
        $this->assertCount(1, $queries);
    }

    public function test_an_agent_in_a_linked_folder_reads_which_project_it_works_in(): void
    {
        $this->actor();

        $project = $this->readyProject('/projects/atlas');
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $projects = $this->createStub(WorkingProjectReader::class);

        $projects->method('projectOf')->willReturn(new Some($project->id));
        $this->app->instance(WorkingProjectReader::class, $projects);

        $line = __('projects.prompts.worked_project', ['id' => $project->id, 'name' => $project->name]);

        $this->assertSame([$line], $this->app->make(ProjectLineReader::class)->linesFor($agent->actorId));
    }

    public function test_a_message_names_the_projects_again_only_once_they_changed(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $agent = $this->agentWithProjects($atlas, $this->readyProject('/projects/hermes'));

        $this->projectLinesAt('SessionStart', $agent);

        $this->assertSame([], $this->projectLinesAt('UserPromptSubmit', $agent));

        [$newest, $oldest] = $this->checkoutsOf($agent);

        $this->dispatch(new EndProjectCheckoutCommand($newest->project_id, $newest->id));

        $this->assertSame(
            [__('projects.prompts.projects_changed'), self::currentLine($atlas)],
            $this->projectLinesAt('UserPromptSubmit', $agent),
        );

        $this->dispatch(new EndProjectCheckoutCommand($oldest->project_id, $oldest->id));

        $this->assertSame([__('projects.prompts.no_project')], $this->projectLinesAt('UserPromptSubmit', $agent));
    }

    public function test_an_agent_on_the_user_s_machine_is_sent_there_and_kept_out_of_its_container(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->agentWithProjects();
        $command = new AddProjectFolderAgentCommand($project->id);

        $this->app->make(CurrentActor::class)->actingAs($agent->actorId, fn () => $this->dispatch($command));

        $line = __('projects.prompts.machine_project', ['name' => $project->fresh()->name]);

        $calls = [
            'apply_patch' => ToolType::Write,
            'Bash' => ToolType::Shell,
            'mcp__journal__processes_start' => ToolType::Journal,
            'mcp__journal__folder_write' => ToolType::Write,
            'Read' => ToolType::Read,
        ];

        $reasons = [];

        foreach ($calls as $name => $type) {
            $call = new HookCall('PreToolUse', [], $type, toolName: new Some($name));
            $response = $this->dispatch(new ListenHookCommand($agent->actorId, $call));

            $reasons[] = $response->reason->getOrElse('');
        }

        $this->assertSame([$line, $line, $line, '', ''], $reasons);
    }

    /**
     * What the agent is sent at the hook.
     *
     * @param  string  $hook
     * @param  AgentResource  $agent
     * @return list<string>
     */
    private function projectLinesAt(string $hook, AgentResource $agent): array
    {
        $call = new HookCall(
            $hook,
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId, $call));

        return $response->context->map(explode("\n", ?))->getOrElse([]);
    }

    /**
     * The line about the project the agent works in.
     */
    private static function currentLine(Project $project): string
    {
        return __('projects.prompts.current_project', [
            'name' => $project->name,
            'folder' => ProjectFolderSource::FOLDER,
        ]);
    }

    /**
     * The line about a project the agent holds beside it.
     */
    private static function besideLine(Project $project): string
    {
        return __('projects.prompts.other_project', [
            'name' => $project->name,
            'folder' => $project->folderBeside(),
        ]);
    }
}
