<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\States\ProjectsRootState;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsAgentProjects;

#[StateTest(ProjectsRootState::class)]
final class ProjectsRootStateTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_a_starting_session_gets_each_project_with_its_folder(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas, $hermes);

        $this->assertSame(
            [self::currentLine($hermes), self::besideLine($atlas)],
            $this->projectLinesAt('SessionStart', $agent),
        );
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
            [__('projects.states.root.changed'), self::currentLine($atlas)],
            $this->projectLinesAt('UserPromptSubmit', $agent),
        );

        $this->dispatch(new EndProjectCheckoutCommand($oldest->project_id, $oldest->id));

        $this->assertSame([__('projects.states.root.none')], $this->projectLinesAt('UserPromptSubmit', $agent));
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

        return $response->context->map(static fn (string $text): array => explode("\n", $text))->getOrElse([]);
    }

    /**
     * The line about the project the agent works in.
     */
    private static function currentLine(Project $project): string
    {
        return __('projects.states.root.current', [
            'name' => $project->name,
            'folder' => ProjectFolderSource::FOLDER,
        ]);
    }

    /**
     * The line about a project the agent holds beside it.
     */
    private static function besideLine(Project $project): string
    {
        return __('projects.states.root.beside', [
            'name' => $project->name,
            'folder' => $project->folderBeside(),
        ]);
    }
}
