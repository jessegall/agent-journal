<?php

declare(strict_types=1);

namespace Domain\Projects\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Projects\Dto\HeldProjects;
use Domain\Projects\Events\ProjectFolderAgentCreated;
use Domain\Projects\Support\CopySetupReader;
use Domain\Projects\Support\ProjectLineReader;
use Generator;
use Override;

/**
 * Sends an agent in a container the projects it holds at the next message once they changed since its overview.
 */
#[StaleAfter(ProjectFolderAgentCreated::class)]
#[State(AgentActorType::class, 'projects.root', isRoot: true)]
final class ProjectsRootState extends ActorState implements ToolRuleSource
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

    /**
     * The copies whose setup commands were started.
     *
     * @var list<string>
     */
    public array $setUpCopyIds = [];

    public function __construct(private readonly ProjectLineReader $lines, private readonly CopySetupReader $setups) {}

    /**
     * Refuses to write or run in the container of an agent whose project stands on its user's machine.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        return $this->lines->machineLineFor($this->actorId)->map(self::rulesOfMachineProject(...))->getOrElse([]);
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps which projects the agent holds, as it reads them in its overview, and starts the setup commands of its own
     * copy of one.
     *
     * @param  HookCall  $call
     * @return Generator<int, CreateBackgroundProcessCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $held = $this->lines->heldBy($this->actorId);

        $this->sentLines = $held->lines;

        if (! $call->isNativeStart()) {
            yield from $this->setUpOwnCopy($held);
        }
    }

    /**
     * Starts the setup commands of a copy made since, and sends the projects again when they are no longer the ones sent
     * last.
     *
     * @param  HookCall  $call
     * @return Generator<int, ContextLine|CreateBackgroundProcessCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $held = $this->lines->heldBy($this->actorId);
        $lines = $held->lines;

        yield from $this->setUpOwnCopy($held);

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
     * Starts the setup commands of the agent's own copy as a process of the agent beside its work, once for each copy.
     *
     * @param  HeldProjects  $held
     * @return Generator<int, CreateBackgroundProcessCommand>
     */
    private function setUpOwnCopy(HeldProjects $held): Generator
    {
        foreach ($this->setups->setupFor($held, $this->actorId) as $setup) {
            if (in_array($setup->copyId, $this->setUpCopyIds, true)) {
                return;
            }

            $this->setUpCopyIds = [...$this->setUpCopyIds, $setup->copyId];

            $data = CreateBackgroundProcessData::ofUser($setup->name, $setup->command);

            yield new CreateBackgroundProcessCommand($data);
        }
    }

    /**
     * The rules for everything that writes or runs in the agent's own container, with where the project stands.
     *
     * @param  string  $line
     * @return list<ToolRuleData>
     */
    private static function rulesOfMachineProject(string $line): array
    {
        return [
            ToolRuleData::deny(ToolConditionData::ofTypes(ToolType::Write, ToolType::Shell)->ofDriver(), $line),
            ...ToolRuleData::denyJournalTools([self::PROCESS_TOOL], $line),
        ];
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
