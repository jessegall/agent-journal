<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Dto\ShellLine;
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
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\ShellLines\ProgramGuard;
use Domain\Core\Agents\ShellLines\ReadOnlyLines;
use Domain\Core\Agents\ShellLines\SecretGuard;
use Domain\Core\Agents\ShellLines\ShellLineRewriter;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Generator;

/**
 * Has each shell line an agent wants to run go through the segment wrapper, so every segment's start and stop reach the
 * journal, and pushes the classification state for the segments without a rule.
 */
#[State(Actor::class, 'agents.shell_line')]
final class ShellLineState extends ActorState
{
    public const string TOOL_USES_BEFORE_CLASSIFYING = 'agents.tool_uses_before_classifying';

    public function __construct(
        private readonly ShellLineReader $reader,
        private readonly CommandClassifier $classifier,
        private readonly StateBuilder $states,
        private readonly ProgramGuard $programGuard,
        private readonly FolderGuard $folderGuard,
        private readonly SecretGuard $secretGuard,
        private readonly ReadOnlyLines $readOnlyLines,
        private readonly ShellLineRewriter $rewriter,
        private readonly UnknownCommandReader $unknownCommands,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Refuses a line that waits, that belongs in a process, as a subagent's tests, checks and builds do, that ends
     * programs by their name on a user's machine, that leaves a subagent's folder or that holds a secret it cannot fill
     * in. Any other line is rewritten so its commands run inside the wrapper, and the agent gets each segment without a
     * rule to classify, a subagent as its parent. The command of a process is only refused when it ends programs.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ShellLineRewrite|ShellLineProof|RecordShellSegmentsCommand|StartWithHook|StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        foreach ($this->processRefusalOf($call) as $reason) {
            yield StateResponse::deny($reason);

            return;
        }

        foreach ($call->shellCall as $shell) {
            $line = $this->reader->read($shell->command, ShellDialect::Bash);

            foreach ($this->refusalOf($call, $line) as $reason) {
                yield StateResponse::deny($reason);

                return;
            }

            if ($this->readOnlyLines->includes($line)) {
                yield new ShellLineProof();
            }

            yield from $this->rewriter->rewrite($this->actorId, $call, $shell, $line);
            yield from $this->unknownCommandsOf($line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Why the line may not run as it was requested; none when it may.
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

        $endsPrograms = $this->programGuard->refusalOf($this->actorId, $line);

        if ($endsPrograms->isDefined()) {
            return $endsPrograms;
        }

        $leavesFolder = $this->folderGuard->refusalOf($this->actorId, $call, $line);

        if ($leavesFolder->isDefined()) {
            return $leavesFolder;
        }

        return $this->secretGuard->refusalOf($this->actorId, $call, $line);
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
            ->map(fn (string $command): ShellLine => $this->reader->read($command, ShellDialect::Bash))
            ->flatMap(fn (ShellLine $line): Option => $this->programGuard->refusalOf($this->actorId, $line));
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
        $classification = $this->classifier->classify($line);

        if ($call->isSubagentTool()) {
            return ShellLineRefusal::processReasonFor($line, $classification);
        }

        return ShellLineRefusal::reasonFor($line, $classification);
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
