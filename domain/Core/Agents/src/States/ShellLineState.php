<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\LineRefusalsData;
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
use Domain\Core\Agents\Contracts\OutsideReachEvent;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\ShellLines\ProcessGuard;
use Domain\Core\Agents\ShellLines\SecretGuard;
use Domain\Core\Agents\ShellLines\ShellLineRewriter;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Domain\Core\Inboxes\Events\MessageCreated;
use Generator;
use Override;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach the
 * journal, and pushes the classification state for the segments without a rule. Keeps a child agent's files in its
 * folder.
 */
#[StaleAfter(OutsideReachEvent::class)]
#[State(Actor::class, 'agents.shell_line')]
final class ShellLineState extends ActorState implements ToolRuleSource
{
    public const string TOOL_USES_BEFORE_CLASSIFYING = 'agents.tool_uses_before_classifying';

    /**
     * What others named to the agent outside its folder, which it may read.
     *
     * @var list<string>
     */
    public array $namedFolders = [];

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
     * What an agent may run in its shell and as a process, and which files it reaches when it has to stay in its folder.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $endsPrograms = $this->processGuard->refusalFor($this->actorId);
        $rules = $this->shellRules($endsPrograms);
        $starters = $this->tools->namesWith(RunsShellCommand::class);

        if ($starters !== [] && $endsPrograms->isDefined()) {
            $rules[] = ToolRuleData::processLine($starters, new LineRefusalsData(endsPrograms: $endsPrograms));
        }

        return $rules;
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps what was named to the agent so far.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->keepNamedFolders();

        return [];
    }

    /**
     * Keeps what was named to the agent, as a turn often begins with new work.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->keepNamedFolders();

        return [];
    }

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
            yield from $this->learnGivenLine($call);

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

    // ----------[ Events ]----------

    /**
     * Keeps what a message names to the agent while it works.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        if ($event->writerId !== $this->actorId) {
            $named = $this->folderGuard->foldersNamedIn($this->actorId, $event->originalBody);

            $this->namedFolders = array_values(array_unique([...$this->namedFolders, ...$named]));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The rule for the shell, with one for what lies outside its folder for an agent that has to stay in it.
     *
     * @param  Option<string>  $endsPrograms  what it reads for a line that ends programs nobody named
     * @return list<ToolRuleData>
     */
    private function shellRules(Option $endsPrograms = new None()): array
    {
        $waits = new Some(__('agents.prompts.no_waiting'));
        $belongsInProcess = new Some(__('agents.prompts.start_as_process'));
        $line = ToolRuleData::shellLine(new LineRefusalsData($waits, $belongsInProcess, $endsPrograms));

        if (! $this->folderGuard->holdsInFolder($this->actorId)) {
            return [$line];
        }

        $refusal = __('agents.prompts.outside_own_folder', [
            'folder' => ToolRuleData::FOLDER,
            'paths' => ToolRuleData::PATHS,
        ]);

        $stays = $this->folderGuard->reachDataOf($this->actorId, $this->namedFolders)
            ->map(ToolRuleData::staysInFolder(?, $refusal))
            ->getOrCall(static fn (): ToolRuleData => ToolRuleData::leaveToStates(
                ToolConditionData::ofTypes(ToolType::Shell, ToolType::Read, ToolType::Write),
            ));

        return [$stays, $line];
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
     * Has the agent say what the unknown commands of a line do that ran already; a refused line taught nothing.
     *
     * @param  HookCall  $call
     * @return Generator
     */
    private function learnGivenLine(HookCall $call): Generator
    {
        foreach ($call->shellCall as $shell) {
            $line = $this->reader->read($shell->command);

            if ($this->refusalOf($call, $line)->isEmpty()) {
                yield from $this->unknownCommandsOf($line);
            }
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
     * Reads what others named to the agent outside its folder.
     */
    private function keepNamedFolders(): void
    {
        $this->namedFolders = $this->folderGuard->foldersNamedTo($this->actorId);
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
