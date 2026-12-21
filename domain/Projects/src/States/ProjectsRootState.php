<?php

declare(strict_types=1);

namespace Domain\Projects\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectLineReader;
use Generator;

/**
 * Sends an agent in a container the projects it holds at the next message once they changed since its overview.
 */
#[State(AgentActorType::class, 'projects.root', isRoot: true)]
final class ProjectsRootState extends ActorState
{
    /**
     * The tool that starts a command in the agent's container.
     */
    private const string PROCESS_TOOL = 'processes_start';

    /**
     * The lines the agent was sent last.
     *
     * @var list<string>
     */
    public array $sentLines = [];

    public function __construct(private readonly ProjectLineReader $lines) {}

    // ----------[ Hooks ]----------

    /**
     * Keeps which projects the agent holds, as it reads them in its overview.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->sentLines = $this->lines->linesFor($this->actorId);

        return [];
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
        $lines = $this->lines->linesFor($this->actorId);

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

    /**
     * Refuses a tool that writes or runs in the container of an agent whose folder is on the user's machine, as nothing it
     * does there reaches the project.
     *
     * @param  HookCall  $call
     * @return Generator<int, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        if (! self::changesContainer($call)) {
            return;
        }

        foreach ($this->lines->machineLineFor($this->actorId) as $line) {
            yield StateResponse::deny($line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the tool writes or runs in the agent's own container.
     */
    private static function changesContainer(HookCall $call): bool
    {
        $journalTool = $call->toolName->filter(JournalTool::isNamed(...))->map(JournalTool::nameOf(...));

        foreach ($journalTool as $name) {
            return $name === self::PROCESS_TOOL;
        }

        return $call->toolType->isOneOf(ToolType::Write, ToolType::Shell);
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
