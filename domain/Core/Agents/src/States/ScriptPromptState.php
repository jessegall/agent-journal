<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Scripts\Dto\ScriptReading;
use App\Engine\Shell\Scripts\ScriptRunReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Support\ScriptOrigin;
use Generator;
use Override;

/**
 * Reminds an agent once in each context, at its first homemade script, to look for an existing project command.
 */
#[State(AgentActorType::class, 'agents.own_script', uniqueBy: new Some([]))]
final class ScriptPromptState extends ActorState implements ToolRuleSource
{
    /**
     * The setting that enables the script prompt.
     */
    public const string ENABLED = 'agents.asks_about_own_scripts';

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
    public array $manifestCommands = [];

    /**
     * The most recent paths written by successful shell calls.
     *
     * @var list<string>
     */
    public array $writtenPaths = [];

    /**
     * The native children prompted in their current context.
     *
     * @var list<string>
     */
    public array $promptedChildren = [];

    public bool $hasPromptedAgent = false;

    /**
     * When this session began, if a start before compaction was seen.
     *
     * @var Option<string>
     */
    public Option $sessionStartedAt;

    public function __construct(
        private readonly Settings $settings,
        private readonly ShellLineReader $lines,
        private readonly ScriptRunReader $scripts,
        private readonly ScriptOrigin $finder,
    ) {}

    /**
     * Renews the prompt for a fresh context.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->manifestCommands = $incoming->manifestCommands;
            $this->hasPromptedAgent = false;

            if ($incoming->sessionStartedAt->isDefined()) {
                $this->sessionStartedAt = $incoming->sessionStartedAt;
                $this->writtenPaths = [];
                $this->promptedChildren = [];
            }
        }
    }

    /**
     * Has the states see a shell command, as only the command says whether it runs a script of the agent's own.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if ($this->isPrompted($caller) || ! $this->settings->switchOf(self::ENABLED)) {
            return [];
        }

        return [ToolRuleData::leaveToStates(ToolConditionData::ofTypes(ToolType::Shell))];
    }

    // ----------[ Hooks ]----------

    /**
     * Puts a line beside the first command that runs a script of the agent's own. The command itself runs.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        if ($call->toolType->isNot(ToolType::Shell) || ! $this->settings->switchOf(self::ENABLED)) {
            return;
        }

        $child = $call->subagentId();
        $hasPromptedAgent = $child->map($this->hasPromptedChild(...))->getOrElse($this->hasPromptedAgent);

        if ($hasPromptedAgent || ! $this->runsAgentScript($call)) {
            return;
        }

        yield new ContextLine($this->promptText());
        yield new OnDelivery(fn (): array => $this->recordPrompt($call));
    }

    /**
     * Remembers paths from completed shell calls so a later call can recognise them.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        if ($call->toolType->isNot(ToolType::Shell) || $call->isFailedTool) {
            return [];
        }

        foreach ($this->readingOf($call) as $reading) {
            $this->rememberWrites($reading->writtenPaths);
        }

        return [];
    }

    /**
     * Renews the prompt when a native child compacts its context.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        foreach ($call->subagentId() as $child) {
            $this->promptedChildren = array_values(array_diff($this->promptedChildren, [$child]));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether it is prompted.
     *
     * @param  ToolCaller  $caller
     * @return bool
     */
    private function isPrompted(ToolCaller $caller): bool
    {
        return $this->hasPromptedAgent && ! $caller->isObserved;
    }

    /**
     * Whether the shell call runs a script from the agent's session.
     */
    private function runsAgentScript(HookCall $call): bool
    {
        foreach ($this->readingOf($call) as $reading) {
            return $this->finder->isIn($reading, $this->writtenPaths, $this->actorId, $this->sessionStartedAt);
        }

        return false;
    }

    /**
     * The script activity in a shell call, if it includes a command.
     *
     * @param  HookCall  $call
     * @return Option<ScriptReading>
     */
    private function readingOf(HookCall $call): Option
    {
        foreach ($call->shellCommand() as $command) {
            $line = $this->lines->read($command, ShellDialect::Bash);
            $reading = $this->scripts->read($line, $call->workingFolder());

            return new Some($reading);
        }

        return new None();
    }

    /**
     * Records successful writes, keeping only the newest distinct paths.
     *
     * @param  list<string>  $paths
     */
    private function rememberWrites(array $paths): void
    {
        $recentWrites = array_reverse($paths);
        $writtenPaths = array_unique([...$recentWrites, ...$this->writtenPaths]);

        $this->writtenPaths = array_slice($writtenPaths, 0, self::REMEMBERED_FILES);
    }

    /**
     * Records that the agent received the prompt.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    private function recordPrompt(HookCall $call): array
    {
        $child = $call->subagentId();

        if ($child->isDefined()) {
            $this->promptedChildren[] = $child->get();
        } else {
            $this->hasPromptedAgent = true;
        }

        return [];
    }

    /**
     * Whether this child received the script prompt in its current context.
     */
    private function hasPromptedChild(string $child): bool
    {
        return in_array($child, $this->promptedChildren, true);
    }

    /**
     * What the agent reads: to look for something that exists before its next script, with the commands of the project.
     */
    private function promptText(): string
    {
        $shown = array_slice($this->manifestCommands, 0, self::SHOWN_COMMANDS);

        if ($shown === []) {
            return __('agents.prompts.own_script');
        }

        $more = count($this->manifestCommands) - count($shown);
        $commands = implode(', ', array_map(static fn (string $command): string => "`{$command}`", $shown));

        if ($more > 0) {
            $commands .= __('agents.prompts.own_script_more', ['count' => $more]);
        }

        return __('agents.prompts.own_script_with_commands', ['commands' => $commands]);
    }
}
