<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Scripts\ScriptRunReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Support\OwnScriptFinder;
use Override;

/**
 * Has an agent look once whether the project already has a command for it, before it runs a script it wrote itself: the
 * first one after its session started or its context was compacted. Each native child is asked for itself.
 */
#[State(AgentActorType::class, 'agents.own_script', uniqueBy: new Some([]))]
final class OwnScriptState extends ActorState
{
    /**
     * The setting that says whether agents are asked.
     */
    public const string ASKS = 'agents.asks_about_own_scripts';

    /**
     * The setting that holds from how many lines on a program inside a command counts as a script.
     */
    public const string LINES = 'agents.own_script_lines';

    /**
     * The most commands of the project the agent is shown.
     */
    private const int SHOWN_COMMANDS = 30;

    /**
     * The most files written by earlier lines that are remembered.
     */
    private const int REMEMBERED_FILES = 20;

    /**
     * The commands the project declares.
     *
     * @var list<string>
     */
    public array $projectCommands = [];

    /**
     * The files the agent wrote with its shell since the start of this stretch of work, the newest last.
     *
     * @var list<string>
     */
    public array $writtenPaths = [];

    /**
     * Who was asked in this stretch of work: the driver's ids of native children, and an empty one for the agent itself.
     *
     * @var list<string>
     */
    public array $asked = [];

    public function __construct(
        private readonly Settings $settings,
        private readonly ShellLineReader $lines,
        private readonly ScriptRunReader $scripts,
        private readonly OwnScriptFinder $finder,
    ) {}

    /**
     * Starts a new stretch of work, in which the agent may be asked again.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->projectCommands = $incoming->projectCommands;
            $this->writtenPaths = [];
            $this->asked = [];
        }
    }

    // ----------[ Hooks ]----------

    /**
     * Holds the first shell line that runs a script of the agent's own; the same line goes on when it is asked for again.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        $asker = $call->subagentId()->getOrElse('');
        $isAsked = in_array($asker, $this->asked, true) || ! $this->settings->switchOf(self::ASKS);

        if ($isAsked || $call->toolType->isNot(ToolType::Shell)) {
            return [];
        }

        foreach ($call->shellCall as $shell) {
            $line = $this->lines->read($shell->command, ShellDialect::Bash);
            $reading = $this->scripts->read($line, $call->workingFolder());

            if ($this->finder->isIn($reading, $this->writtenPaths, $this->actorId)) {
                $this->asked[] = $asker;

                return [StateResponse::deny($this->question())];
            }

            $this->writtenPaths = array_slice(
                [...$this->writtenPaths, ...$reading->writtenPaths],
                -self::REMEMBERED_FILES,
            );
        }

        return [];
    }

    /**
     * Lets a native child be asked again once its own context was compacted.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        foreach ($call->subagentId() as $childId) {
            $this->asked = array_values(array_diff($this->asked, [$childId]));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * What the agent reads: to look for something that exists first, with the commands the project declares.
     */
    private function question(): string
    {
        $shown = array_slice($this->projectCommands, 0, self::SHOWN_COMMANDS);

        if ($shown === []) {
            return __('agents.prompts.own_script');
        }

        $more = count($this->projectCommands) - count($shown);
        $commands = implode(', ', array_map(static fn (string $command): string => "`{$command}`", $shown));

        return __('agents.prompts.own_script_with_commands', [
            'commands' => $more > 0 ? $commands.__('agents.prompts.own_script_more', ['count' => $more]) : $commands,
        ]);
    }
}
