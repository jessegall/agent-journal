<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\Option;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\ShellLineProof;
use App\Engine\States\ShellLineRewrite;
use App\Engine\States\StartWithHook;
use App\Engine\States\StateResponse;
use App\Mcp\Attributes\RunsShellCommand;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\ShellLines\ProcessGuard;
use Domain\Core\Agents\ShellLines\SecretGuard;
use Domain\Core\Agents\ShellLines\ShellLineRewriter;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Generator;
use Override;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach the
 * journal, and pushes the classification state for the segments without a rule. Keeps a child agent's files in its
 * folder.
 */
#[State(Actor::class, 'agents.shell_line')]
final class ShellLineState extends ActorState implements ToolRuleSource
{
    public const string TOOL_USES_BEFORE_CLASSIFYING = 'agents.tool_uses_before_classifying';

    public function __construct(
        private readonly ShellLineReader $reader,
        private readonly StateBuilder $states,
        private readonly ProcessGuard $processGuard,
        private readonly FolderGuard $folderGuard,
        private readonly SecretGuard $secretGuard,
        private readonly ShellLineRewriter $rewriter,
        private readonly UnknownCommandReader $unknownCommands,
        private readonly HookTimer $timer,
        private readonly ToolIndex $tools,
    ) {}

    /**
     * Has the states see a shell command and a process, and the files an agent names that has to stay in its folder, as
     * what may run depends on those.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $rules = $this->shellRules();
        $starters = $this->tools->namesWith(RunsShellCommand::class);

        if ($starters !== []) {
            $rules[] = ToolRuleData::leaveToStates(ToolConditionData::ofJournalTools($starters));
        }

        return $rules;
    }

    // ----------[ Hooks ]----------

    /**
     * Refuses a shell line or a process that may not run, and rewrites any other line so its commands run inside the
     * wrapper.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ShellLineRewrite|ShellLineProof|OnDelivery|RecordShellSegmentsCommand|StartWithHook|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        if ($call->hasResponse()) {
            yield from $this->keepGivenSegments($call);

            return;
        }

        foreach ($this->toolRefusalOf($call) as $reason) {
            yield StateResponse::deny($reason);

            return;
        }

        foreach ($call->shellCall as $shell) {
            yield from $this->reviewShell($call, $shell);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The rule for the shell. For an agent that has to stay in its folder the states also see the files it names, and a
     * line that may leave the folder.
     *
     * @return list<ToolRuleData>
     */
    private function shellRules(): array
    {
        $line = ToolRuleData::shellLine(__('agents.prompts.start_as_process'));

        if (! $this->folderGuard->holdsInFolder($this->actorId)) {
            return [$line];
        }

        $anyLine = ToolConditionData::ofTypes(ToolType::Shell);

        $leavingLine = $this->folderGuard->folderOf($this->actorId)
            ->map($anyLine->leaving(...))
            ->getOrElse($anyLine);

        return [
            ToolRuleData::leaveToStates(ToolConditionData::ofTypes(ToolType::Read, ToolType::Write)),
            ToolRuleData::leaveToStates($leavingLine),
            $line,
        ];
    }

    /**
     * Keeps the parts of a line that runs in the wrapper already, so their times can be recorded.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, RecordShellSegmentsCommand>
     */
    private function keepGivenSegments(HookCall $call): Generator
    {
        if ($call->givenSegments === []) {
            return;
        }

        $folder = $call->workingFolder();

        $segments = array_map(
            static fn (WrappedSegmentData $segment): WrappedSegmentData => $segment->withoutFolders($folder),
            $call->givenSegments,
        );

        foreach ($call->shellCall->flatMap(static fn (ShellCall $shell): Option => $shell->toolCallId) as $toolCallId) {
            yield new RecordShellSegmentsCommand($this->actorId, $toolCallId, $segments);
        }
    }

    /**
     * Refuses the line or rewrites it; the agent gets each segment without a rule to classify, a child agent as its
     * parent.
     *
     * @param  HookCall  $call
     * @param  ShellCall  $shell
     * @return Generator<mixed, ShellLineRewrite|ShellLineProof|OnDelivery|StartWithHook|StateResponse>
     */
    private function reviewShell(HookCall $call, ShellCall $shell): Generator
    {
        $this->timer->startLine();

        $line = $this->reader->read($shell->command);

        foreach ($this->refusalOf($call, $line) as $reason) {
            $this->timer->endLine();

            yield StateResponse::deny($reason);

            return;
        }

        if ($line->isReadOnly) {
            yield new ShellLineProof();
        }

        yield from $this->rewriter->rewrite($this->actorId, $call, $shell, $line);
        yield from $this->unknownCommandsOf($line);

        $this->timer->endLine();
    }

    /**
     * Why the line may not run as it was requested: it waits or belongs in a process, it ends programs by their name,
     * it leaves the folder of a child agent, or it holds a secret that cannot be filled in; none when it may run.
     *
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    private function refusalOf(HookCall $call, ShellLine $line): Option
    {
        $waits = $this->waitRefusalOf($call, $line);

        if ($waits->isDefined()) {
            return $waits;
        }

        $endsProcesses = $this->processGuard->refusalOf($this->actorId, $line);

        if ($endsProcesses->isDefined()) {
            return $endsProcesses;
        }

        $leavesFolder = $this->folderGuard->refusalOf($this->actorId, $call, $line);

        if ($leavesFolder->isDefined()) {
            return $leavesFolder;
        }

        return $this->secretGuard->refusalOf($this->actorId, $call, $line);
    }

    /**
     * Why the tool itself may not run, whatever its shell line: it starts a process that may not, or it changes a file
     * outside the folder of the agent; none when it may.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function toolRefusalOf(HookCall $call): Option
    {
        $process = $this->processRefusalOf($call);

        if ($process->isDefined()) {
            return $process;
        }

        return $this->folderGuard->fileRefusalOf($this->actorId, $call);
    }

    /**
     * Why the process the agent starts with a tool of the journal must be refused; none when it may run.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function processRefusalOf(HookCall $call): Option
    {
        return $call->processCommand()
            ->map($this->reader->read(...))
            ->flatMap($this->processGuard->refusalOf($this->actorId, ?));
    }

    /**
     * Why the line must be refused, as it waits or belongs in a process.
     *
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    private function waitRefusalOf(HookCall $call, ShellLine $line): Option
    {
        if ($call->isNativeTool()) {
            return ShellLineRefusal::processReasonFor($line);
        }

        return ShellLineRefusal::reasonFor($line);
    }

    /**
     * The state in which the agent classifies the commands of the line without a rule; none when every command has one.
     *
     * @param  ShellLine  $line
     * @return Generator<mixed, StartWithHook>
     */
    private function unknownCommandsOf(ShellLine $line): Generator
    {
        $unknown = $this->unknownCommands->commandsIn($line);

        if ($unknown === []) {
            return;
        }

        $values = [
            'unclassified' => $unknown,
            'unannounced' => array_values($unknown),
        ];

        yield new StartWithHook($this->states->build(ClassifyCommandsState::class, $values, $this->actorId));
    }
}
