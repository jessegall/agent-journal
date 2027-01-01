<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunFolderFound;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Shell\Contracts\ShellLineReader;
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
use App\Engine\States\ShellLineRewrite;
use App\Engine\States\StartWithHook;
use App\Engine\States\StateResponse;
use App\Mcp\Attributes\RunsShellCommand;
use Domain\Core\Agents\Contracts\OutsideReachEvent;
use Domain\Core\Agents\ShellLines\EnvironmentGuard;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\ShellLines\ProcessGuard;
use Domain\Core\Agents\ShellLines\SecretGuard;
use Domain\Core\Agents\ShellLines\ShellLineRewriter;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Domain\Core\Inboxes\Events\MessageCreated;
use Generator;
use Override;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach the
 * journal, and pushes the classification state for the segments without a rule. Keeps a child agent's files in its
 * folder.
 */
#[State(Actor::class, 'agents.shell_line')]
#[StaleAfter(OutsideReachEvent::class, DriverRunFolderFound::class)]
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
        private readonly EnvironmentGuard $environmentGuard,
        private readonly ShellLineRewriter $rewriter,
        private readonly HookTimer $timer,
        private readonly ToolIndex $tools,
        private readonly ActorOriginReader $origins,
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
        $starters = $this->tools->namesWith(RunsShellCommand::class);
        $line = $this->lineRuleOf($endsPrograms);
        $rules = [...$this->folderRules($starters), $line];

        if ($starters !== []) {
            $refusals = new LineRefusalsData(endsPrograms: $endsPrograms, readsEnvironment: self::environmentRefusal());

            $rules[] = ToolRuleData::processLine($starters, $refusals);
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
     * @return Generator<mixed, ShellLineRewrite|OnDelivery|StartWithHook|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        if ($call->hasResponse()) {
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
     * Keeps what a message names to the agent while it works, unless its writer is the agent or from outside this
     * journal.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('readerActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        if ($event->writerId !== $this->actorId && $this->origins->originsOf([$event->writerId]) === []) {
            $named = $this->folderGuard->foldersNamedIn($this->actorId, $event->originalBody);

            $this->namedFolders = array_values(array_unique([...$this->namedFolders, ...$named]));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The rule for a line of the shell that waits, belongs in a process or ends programs nobody named.
     *
     * @param  Option<string>  $endsPrograms  what it reads for a line that ends programs nobody named
     * @return ToolRuleData
     */
    private function lineRuleOf(Option $endsPrograms = new None()): ToolRuleData
    {
        $waits = new Some(__('agents.prompts.no_waiting'));
        $belongsInProcess = new Some(__('agents.prompts.start_as_process'));

        $readsEnvironment = self::environmentRefusal();
        $refusals = new LineRefusalsData($waits, $belongsInProcess, $endsPrograms, $readsEnvironment);

        return ToolRuleData::shellLine($refusals);
    }

    /**
     * What an agent reads for a line that prints the environment of a program.
     *
     * @return Option<string>
     */
    private static function environmentRefusal(): Option
    {
        return new Some(__('agents.prompts.prints_environment'));
    }

    /**
     * The rules for what lies outside its folder, for an agent that has to stay in it.
     *
     * @param  list<string>  $starters  the tools of the journal that start a process
     * @return list<ToolRuleData>
     */
    private function folderRules(array $starters): array
    {
        if (! $this->folderGuard->holdsInFolder($this->actorId)) {
            return [];
        }

        $refusal = __('agents.prompts.outside_own_folder', [
            'folder' => ToolRuleData::FOLDER,
            'paths' => ToolRuleData::PATHS,
        ]);

        $reach = $this->folderGuard->reachDataOf($this->actorId, $this->namedFolders);

        $stays = $reach
            ->map(ToolRuleData::staysInFolder(?, $refusal))
            ->getOrCall(static fn (): ToolRuleData => ToolRuleData::folderPending(__('agents.prompts.folder_pending')));

        if ($starters === []) {
            return [$stays];
        }

        return [$stays, ...$reach->map(ToolRuleData::processStaysInFolder($starters, ?, $refusal))];
    }

    /**
     * Has the agent say what the unknown commands of a line do that ran already; a refused line taught nothing.
     *
     * @param  HookCall  $call
     * @return Generator
     */
    private function learnGivenLine(HookCall $call): Generator
    {
        if ($call->givenDecision->is(HookDecision::Deny)) {
            return;
        }

        foreach ($call->shellCall as $shell) {
            yield from $this->unknownCommandsOf($this->reader->read($shell->command));
        }
    }

    /**
     * Refuses the line or rewrites it; the agent gets each segment without a rule to classify, a child agent as its
     * parent.
     *
     * @param  HookCall  $call
     * @param  ShellCall  $shell
     * @return Generator<mixed, ShellLineRewrite|OnDelivery|StartWithHook|StateResponse>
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

        yield from $this->rewriter->rewrite($this->actorId, $call, $shell, $line);
        yield from $this->unknownCommandsOf($line);

        $this->timer->endLine();
    }

    /**
     * Why the line may not run as it was requested in the shell: it waits or belongs in a process, or its command may
     * not run at all; none when it may run.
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

        return $this->commandRefusalOf($call, $line);
    }

    /**
     * Why a command may not run, in the shell or as a process: it prints an environment, it ends programs by their
     * name, it leaves the folder of a child agent, or it holds a secret that cannot be filled in; none when it may run.
     *
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    private function commandRefusalOf(HookCall $call, ShellLine $line): Option
    {
        $printsEnvironment = $this->environmentGuard->refusalOf($line);

        if ($printsEnvironment->isDefined()) {
            return $printsEnvironment;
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
        if (! $this->startsProcess($call)) {
            return new None();
        }

        return $call->processCommand()
            ->map($this->reader->read(...))
            ->flatMap($this->commandRefusalOf($call, ?));
    }

    /**
     * Whether the tool starts a command as a process; other tools of the journal only name one.
     */
    private function startsProcess(HookCall $call): bool
    {
        $starters = $this->tools->namesWith(RunsShellCommand::class);

        return $starters !== [] && ToolConditionData::ofJournalTools($starters)->holdsFor($call);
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
        $unknown = $line->unknownCommands();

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
