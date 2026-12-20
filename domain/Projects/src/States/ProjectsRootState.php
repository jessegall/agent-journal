<?php

declare(strict_types=1);

namespace Domain\Projects\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Generator;

/**
 * Sends an agent in a container the projects it holds when its session starts, and again at the next message once they changed.
 */
#[State(AgentActorType::class, 'projects.root', isRoot: true)]
final class ProjectsRootState extends ActorState
{
    /**
     * The lines the agent was sent last.
     *
     * @var list<string>
     */
    public array $sentLines = [];

    public function __construct(private readonly DriverRunStore $runs) {}

    // ----------[ Hooks ]----------

    /**
     * Sends which projects the agent holds, and where.
     *
     * @param  HookCall  $call
     * @return Generator<int, ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $this->sentLines = $this->projectLines();

        yield from $this->contextLinesOf($this->sentLines);
    }

    /**
     * Sends the projects again when they are no longer the ones sent last.
     *
     * @param  HookCall  $call
     * @return Generator<int, ContextLine>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $lines = $this->projectLines();

        if ($lines === $this->sentLines) {
            return;
        }

        $this->sentLines = $lines;

        if ($lines === []) {
            yield new ContextLine(__('projects.prompts.no_project'));

            return;
        }

        yield new ContextLine(__('projects.prompts.projects_changed'));
        yield from $this->contextLinesOf($lines);
    }

    // ----------[ Internals ]----------

    /**
     * A line for each project the agent holds, the one it works in first; none for an agent on a user's own machine.
     *
     * @return list<string>
     */
    private function projectLines(): array
    {
        $isElsewhere = $this->runs->openRunOfActor($this->actorId)->filterNot(self::worksInContainer(...))->isDefined();

        if ($isElsewhere) {
            return [];
        }

        $lines = [];

        foreach (ProjectCheckout::query()->activeOf($this->actorId)->get() as $checkout) {
            $lines[] = self::lineOf($checkout, $lines === []);
        }

        return $lines;
    }

    /**
     * The line about the project folder: the one the agent works in, or one beside it.
     */
    private static function lineOf(ProjectCheckout $checkout, bool $isCurrent): string
    {
        $project = $checkout->project;

        if ($isCurrent) {
            return __('projects.prompts.current_project', [
                'name' => $project->name,
                'folder' => ProjectFolderSource::FOLDER,
            ]);
        }

        return __('projects.prompts.other_project', [
            'name' => $project->name,
            'folder' => $project->folderBeside(),
        ]);
    }

    /**
     * Whether the run's agent works in a container of the journal.
     */
    private static function worksInContainer(DriverRun $run): bool
    {
        return $run->driver::worksInAgentContainer();
    }

    /**
     * Each text as a line the agent reads.
     *
     * @param  list<string>  $texts
     * @return Generator<int, ContextLine>
     */
    private function contextLinesOf(array $texts): Generator
    {
        foreach ($texts as $text) {
            yield new ContextLine($text);
        }
    }
}
