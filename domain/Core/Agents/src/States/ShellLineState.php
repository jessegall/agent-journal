<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\ShellLineProof;
use App\Engine\States\ShellLineRewrite;
use App\Engine\States\StartWithHook;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Support\OutsidePathReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Domain\Core\Agents\Support\SubagentReach;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Generator;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach the
 * journal, and pushes the classification state for the segments without a rule.
 */
#[State(Actor::class, 'agents.shell_line')]
final class ShellLineState extends ActorState
{
    /**
     * The tool uses before classifying.
     */
    public const string TOOL_USES_BEFORE_CLASSIFYING = 'agents.tool_uses_before_classifying';

    /**
     * How the token of a secret starts, which only the journal's own wrapper fills in.
     */
    private const string SECRET_TOKEN_START = '[[secret:';

    public function __construct(
        private readonly LineWrapper $wrapper,
        private readonly ShellLineReader $reader,
        private readonly CommandClassifier $classifier,
        private readonly SegmentShape $shapes,
        private readonly StateBuilder $states,
        private readonly ActorDriverReader $drivers,
        private readonly WalkedAgentReader $agents,
        private readonly DriverRunStore $runs,
        private readonly AccountProviderRegistry $providers,
        private readonly SubagentReach $subagentReach,
        private readonly OutsidePathReader $outsidePaths,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Refuses a line that waits, or that belongs in a process, as a subagent's tests, checks and builds do. Any other
     * line is rewritten so its commands run inside the wrapper, and the agent gets each segment without a rule to
     * classify.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ShellLineRewrite|ShellLineProof|RecordShellSegmentsCommand|StartWithHook|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        foreach ($call->shellCall as $shell) {
            $line = $this->reader->read($shell->command, ShellDialect::Bash);
            $refusal = $this->refusalOf($call, $line);

            foreach ($refusal as $reason) {
                yield StateResponse::deny($reason);

                return;
            }

            foreach ($this->reachOf($call) as $reach) {
                $outside = $this->outsideOf($line, $reach);

                if ($outside !== [] && ! $this->isReadAllowedOutside($line, $outside)) {
                    yield StateResponse::deny(__('agents.prompts.outside_own_folder', [
                        'folder' => $reach->folder,
                        'paths' => implode(', ', $outside),
                    ]));

                    return;
                }
            }

            foreach ($this->secretRefusalOf($call, $shell, $line) as $reason) {
                yield StateResponse::deny($reason);

                return;
            }

            if ($this->isReadOnly($line)) {
                yield new ShellLineProof();
            }

            if ($call->isSubagentTool()) {
                yield from $this->wrappedForSubagent($call, $shell, $line);

                // A subagent is asked to classify the commands the journal does not know, as its parent is.
                yield from $this->unclassifiedCommandsOf($line);

                return;
            }

            if ($this->runsRewrittenShellLines()) {
                yield from $this->wrapped(
                    $shell,
                    $line,
                    marksLine: $call->isUnrestricted(),
                    folder: $call->workingFolder(),
                );
            }

            yield from $this->unclassifiedCommandsOf($line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Why a shell line must be refused, if it cannot be run as requested.
     *
     * @param  HookCall  $call
     * @param  ShellLine  $line
     * @return Option<string>
     */
    private function refusalOf(HookCall $call, ShellLine $line): Option
    {
        $classification = $this->classifier->classify($line);

        if ($call->isSubagentTool()) {
            return ShellLineRefusal::processReasonFor($line, $classification);
        }

        return ShellLineRefusal::reasonFor($line, $classification);
    }

    /**
     * Whether the line only reads, at paths outside the folder that the subagent may read.
     *
     * @param  ShellLine  $line
     * @param  list<string>  $outside
     * @return bool
     */
    private function isReadAllowedOutside(ShellLine $line, array $outside): bool
    {
        return $this->isReadOnly($line) && $this->subagentReach->letsRead($this->actorId, $outside);
    }

    /**
     * Why a line with the token of a secret must be refused: its program would get the token instead of the value.
     *
     * @param  HookCall  $call
     * @param  ShellCall  $shell
     * @param  ShellLine  $line
     * @return Option<string>
     */
    private function secretRefusalOf(HookCall $call, ShellCall $shell, ShellLine $line): Option
    {
        if (! str_contains($shell->command, self::SECRET_TOKEN_START)) {
            return new None();
        }

        if ($call->isSubagentTool()) {
            return new Some(__('agents.prompts.secret_in_subagent'));
        }

        if (! $this->runsRewrittenShellLines()) {
            return new Some(__('agents.prompts.secret_in_process'));
        }

        $unfilled = $this->wrapper->unfilledTokensOf($line);

        if ($unfilled === []) {
            return new None();
        }

        return new Some(__('agents.prompts.secret_not_filled', ['secrets' => implode(', ', $unfilled)]));
    }

    /**
     * What the shell lines of a local subagent may reach, and those of a native child its driver started; none for any
     * other agent.
     *
     * @param  HookCall  $call
     * @return Option<FolderReach>
     */
    private function reachOf(HookCall $call): Option
    {
        return $this->agents->agentOf($this->machineActorId())
            ->filter(static fn (Agent $agent): bool => $agent->parent_id->isDefined() && $agent->isLocal())
            ->flatMap(static fn (): Option => $call->workingFolder())
            ->map($this->folderReach(...));
    }

    /**
     * The agent whose driver runs on the machine: this one, or for a native child the one whose driver started it.
     */
    private function machineActorId(): string
    {
        return $this->runs->openRunOfActor($this->actorId)
            ->map(static fn (DriverRun $run): string => $run->machineRun()->actor_id)
            ->getOrElse($this->actorId);
    }

    /**
     * The paths of the line the subagent may not reach. A line that only reads also reaches what the subagent may read
     * outside its folder.
     *
     * @param  ShellLine  $line
     * @param  FolderReach  $reach
     * @return list<string>
     */
    private function outsideOf(ShellLine $line, FolderReach $reach): array
    {
        if (! $this->isReadOnly($line)) {
            return $reach->outsideOf($line, static fn (): bool => false);
        }

        return $reach->outsideOf(
            $line,
            fn (string $path): bool => $this->outsidePaths->isReadableBy($this->machineActorId(), $path, $reach),
        );
    }

    /**
     * Whether the whole line is proven to only read.
     */
    private function isReadOnly(ShellLine $line): bool
    {
        return $line->outcome->is(LineOutcome::Complete) && $this->classifier->classify($line)->isReadOnly();
    }

    /**
     * The folders a local subagent may use from its working folder.
     */
    private function folderReach(string $folder): FolderReach
    {
        $startFolder = $this->startFolder();
        $caches = $this->providers->homeCacheFolders();

        return FolderReach::from($folder, $caches, $startFolder);
    }

    /**
     * The folder the agent's run started in; none when the run does not say.
     *
     * @return Option<string>
     */
    private function startFolder(): Option
    {
        return $this->runs->openRunOfActor($this->actorId)
            ->flatMap(static fn (DriverRun $run): Option => $run->machineRun()->working_folder);
    }

    /**
     * Whether the agent's driver runs a rewritten shell line, which its hook protocol answers.
     */
    private function runsRewrittenShellLines(): bool
    {
        $provider = $this->agents->agentOf($this->actorId)->flatMap($this->drivers->providerOf(...));

        return $provider->filter(self::runsRewrittenShellLinesOn(...))->isDefined();
    }

    /**
     * Whether the provider's hook protocol runs a rewritten shell line.
     */
    private static function runsRewrittenShellLinesOn(AccountProvider $provider): bool
    {
        return $provider->hookProtocol()::runsRewrittenShellLines();
    }

    /**
     * The rewrite of a native child's line, which never fills in a secret. A driver that may refuse the line keeps it as
     * it was requested, since a rewritten line always runs.
     *
     * @param  HookCall  $call
     * @param  ShellCall  $shell
     * @param  ShellLine  $line
     * @return Generator<mixed, ShellLineRewrite|RecordShellSegmentsCommand>
     */
    private function wrappedForSubagent(HookCall $call, ShellCall $shell, ShellLine $line): Generator
    {
        if ($call->isUnrestricted() && $this->runsRewrittenShellLines()) {
            yield from $this->wrapped(
                $shell,
                $line,
                marksLine: true,
                isOfSubagent: true,
                folder: $call->workingFolder(),
            );
        }
    }

    /**
     * The rewrite of a shell call's line and, for a call with an id, the command that keeps its segments, their texts as
     * read in the agent's working folder; nothing when no segment is wrapped.
     *
     * @param  ShellCall  $shell
     * @param  ShellLine  $line
     * @param  bool  $marksLine  whether a line such as a loop gets an id too; a rewritten line runs without a question
     * @param  bool  $isOfSubagent  whether a native child of the agent runs the line
     * @param  Option<string>  $folder
     * @return Generator<mixed, ShellLineRewrite|RecordShellSegmentsCommand>
     */
    private function wrapped(
        ShellCall $shell,
        ShellLine $line,
        bool $marksLine,
        bool $isOfSubagent = false,
        Option $folder = new None(),
    ): Generator {
        $wrapped = $this->wrapper->wrap($line, fillsSecrets: ! $isOfSubagent, marksLine: $marksLine);
        $segments = [];

        foreach ($wrapped->segments as $segment) {
            $segments[] = $segment->withoutFolders($folder);
        }

        if (! $wrapped->isWrapped()) {
            return;
        }

        yield new ShellLineRewrite($wrapped->source);

        foreach ($shell->toolCallId as $toolCallId) {
            yield new RecordShellSegmentsCommand(
                $this->actorId,
                $toolCallId,
                $shell->command,
                $wrapped->source,
                $segments,
                $isOfSubagent,
            );
        }
    }

    /**
     * The classification state for the segments of the line without a rule, its own functions left out; none when every segment has one.
     *
     * @param  ShellLine  $line
     * @return Generator<mixed, StartWithHook>
     */
    private function unclassifiedCommandsOf(ShellLine $line): Generator
    {
        $classification = $this->classifier->classify($line);
        $unclassified = [];

        foreach ($line->segments as $index => $segment) {
            $isOwnFunction = $segment->programName()->filter($line->definesFunction(...))->isDefined();

            if ($isOwnFunction || ! $this->isUnknownToRules($classification->segments[$index])) {
                continue;
            }

            $text = $line->textOf($segment);

            $unclassified[$this->shapes->ofCommand($text)] = $text;
        }

        if ($unclassified !== []) {
            $values = [
                'unclassified' => $unclassified,
                'unannounced' => array_values($unclassified),
            ];

            $child = $this->states->build(ClassifyCommandsState::class, $values, $this->actorId);

            yield new StartWithHook($child);
        }
    }

    /**
     * Whether no rule covers the command, so the agent has to classify it.
     */
    private function isUnknownToRules(SegmentClassification $classified): bool
    {
        return ! $classified->isKnown() && array_all($classified->unresolved, self::isReasonUnknownToRules(...));
    }

    /**
     * Whether a reason only says the rules lack the command, subcommand or option.
     */
    private static function isReasonUnknownToRules(UnresolvedReason $reason): bool
    {
        return $reason->isUnknownToRules();
    }
}
