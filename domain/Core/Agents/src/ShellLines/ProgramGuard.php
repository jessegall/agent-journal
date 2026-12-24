<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Scripts\ScriptRunReader;
use App\Engine\Shell\Scripts\ShellInvocation;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\RunText;
use Domain\Core\Agents\Support\WalkedAgentReader;

/**
 * Keeps an agent on a user's machine from ending programs by a name or a search, which also ends the user's own.
 */
final readonly class ProgramGuard
{
    /**
     * The programs that end every program that fits a name.
     */
    private const array ENDING_BY_NAME = ['pkill', 'killall'];

    /**
     * A program that finds others by a name, a port or a list; ps -p only looks at the numbers it is given.
     */
    private const string SEARCH = '/(?<![\w.-])(?:pgrep|pidof|lsof|fuser|ps(?!\s+-p\s))(?![\w.-])/';

    /**
     * Where a command starts in a loop or a block.
     */
    private const string COMMAND_START = '(?:^|[;&|({\n]|\b(?:do|then|else|xargs|sudo)\s)\s*(?:\S*\/)?';

    /**
     * A program in a loop or a block that ends others by their name.
     */
    private const string BLOCK_ENDING_BY_NAME = '/'.self::COMMAND_START.'(?:pkill|killall)(?![\w.-])/';

    /**
     * A kill in a loop or a block whose numbers are only known when it runs; the quotes of one are an underscore.
     */
    private const string BLOCK_KILL = '/'.self::COMMAND_START.'kill(?:\s+-\w+)*\s*(?:[$_`]|$|[;&|)}\n])/';

    public function __construct(private WalkedAgentReader $agents, private ScriptRunReader $commands) {}

    /**
     * Why the line must be refused, as it ends programs nobody named one by one; none when it may run.
     *
     * @param  string  $actorId
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public function refusalOf(string $actorId, ShellLine $line): Option
    {
        $endsPrograms = array_any(
            $this->commands->commandsIn($line),
            static fn (ShellInvocation $command): bool => self::endsManyPrograms($command, $line),
        ) || self::endsProgramsInBlock($line);

        if ($endsPrograms && $this->isOnUserMachine($actorId)) {
            return new Some(__('agents.prompts.ends_programs_by_name'));
        }

        return new None();
    }

    /**
     * Whether the agent, or the one whose driver started it, runs on the machine of its user.
     */
    private function isOnUserMachine(string $actorId): bool
    {
        $machineActorId = $this->agents->openRunOf($actorId)
            ->map(static fn (DriverRun $run): string => $run->machineRun()->actor_id)
            ->getOrElse($actorId);

        return $this->agents->agentOf($machineActorId)
            ->filter(static fn (Agent $agent): bool => $agent->isLocal())
            ->isDefined();
    }

    /**
     * Whether the command ends programs outside a container by their name or by what a search finds.
     */
    private static function endsManyPrograms(ShellInvocation $command, ShellLine $line): bool
    {
        $program = basename($command->program);

        if ($command->isInContainer) {
            return false;
        }

        return in_array($program, self::ENDING_BY_NAME, true)
            || ($program === 'kill' && self::endsFoundPrograms($command->arguments, $line));
    }

    /**
     * Whether a loop or a block, which the reader does not split, ends programs by their name or by a search.
     */
    private static function endsProgramsInBlock(ShellLine $line): bool
    {
        if ($line->outcome->is(LineOutcome::Complete)) {
            return false;
        }

        $text = RunText::of($line);

        return preg_match(self::BLOCK_ENDING_BY_NAME, $text) === 1
            || (preg_match(self::BLOCK_KILL, $text) === 1 && preg_match(self::SEARCH, $text) === 1);
    }

    /**
     * Whether kill gets all programs, those a search finds, or its numbers from the command before it, as with xargs.
     *
     * @param  list<Argument>  $arguments
     * @param  ShellLine  $line
     * @return bool
     */
    private static function endsFoundPrograms(array $arguments, ShellLine $line): bool
    {
        $last = array_last($arguments);
        $isEveryProgram = count($arguments) > 1 && self::isWritten($last, '/^-1$/');
        $isWithoutNumber = $last === null || (count($arguments) === 1 && self::isWritten($last, '/^-(?![lL])/'));
        $isKnownWhenRun = array_any(
            $arguments,
            static fn (Argument $argument): bool => $argument->literal()->isEmpty(),
        );

        return $isEveryProgram
            || (($isWithoutNumber || $isKnownWhenRun) && preg_match(self::SEARCH, $line->source) === 1);
    }

    /**
     * Whether the argument is written out and fits the pattern.
     */
    private static function isWritten(Argument $argument, string $pattern): bool
    {
        return $argument->literal()
            ->filter(static fn (string $text): bool => preg_match($pattern, $text) === 1)
            ->isDefined();
    }
}
