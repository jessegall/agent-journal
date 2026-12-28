<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Lines\Dto\SegmentEffect;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\Action;
use Illuminate\Support\Str;

/**
 * Why an agent may not run a line in its shell: it waits there, or it runs a test, a check or a build, which belong in
 * a process the user can follow and whose end the agent is notified of.
 */
final readonly class ShellLineRefusal
{
    /**
     * The seconds a line may pause, such as for a page to draw.
     */
    private const int PAUSE_SECONDS = 5;

    /**
     * A loop up to any place in one of its rounds.
     */
    private const string ROUND = '(?:^|[;&|({\n])\s*(?:while|until|for)\s.*?[;\n]\s*do\s(?:(?!\bdone\b).)*?';

    /**
     * A loop that sleeps between its rounds, or reads with a time limit.
     */
    private const string PAUSING_LOOP = '/'.self::ROUND.'\b(?:sleep\s|read\s+-t)/s';

    /**
     * A loop that runs a program which takes code in the line.
     */
    private const string CODE_LOOP = '/'.self::ROUND.'\b(?:perl|python3?|node|ruby|php)\b/s';

    /**
     * What makes such code pause.
     */
    private const array PAUSES_IN_CODE = ['sleep(', 'sleep ', 'select(undef', 'setTimeout('];

    /**
     * A pause of the line itself.
     */
    private const string SLEEP = '/(?:^|[;&|({\n]|\b(?:do|then|else)\s)\s*+sleep\s+(\d+(?:\.\d+)?)([smhd]?)/';

    /**
     * The seconds in each unit sleep takes.
     */
    private const array UNIT_SECONDS = [
        's' => 1,
        'm' => 60,
        'h' => 3600,
        'd' => 86400,
    ];

    /**
     * What the agent reads when the line is refused; none for a line it may run.
     *
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public static function reasonFor(ShellLine $line): Option
    {
        $runText = RunText::of($line);

        if (self::mayPauseInLoop($runText, $line->source) || self::pausedSecondsIn($runText) > self::PAUSE_SECONDS) {
            return Option::fromValue(__('agents.prompts.no_waiting'));
        }

        return self::processReasonFor($line);
    }

    /**
     * The refusal for a line that belongs in a process, including a child agent's line. A lint of single files does
     * not, as it ends within a second.
     *
     * @param  ShellLine  $line
     * @return Option<string>
     */
    public static function processReasonFor(ShellLine $line): Option
    {
        foreach ($line->segments as $segment) {
            if (self::isTestOrBuild($segment->does) && ! FileLintReader::isFileLint($segment)) {
                return Option::fromValue(__('agents.prompts.start_as_process'));
            }
        }

        return new None();
    }

    /**
     * Whether the line pauses in a loop, whatever makes it pause. A line too long to search counts as one that does, as the
     * guard must see all of it.
     */
    private static function mayPauseInLoop(string $runText, string $source): bool
    {
        if (Str::contains($runText, ['sleep', 'read']) && preg_match(self::PAUSING_LOOP, $runText) !== 0) {
            return true;
        }

        return Str::contains($source, self::PAUSES_IN_CODE) && preg_match(self::CODE_LOOP, $runText) === 1;
    }

    /**
     * How long the line sleeps in all; without end when it is too long to search.
     */
    private static function pausedSecondsIn(string $text): float
    {
        if (preg_match_all(self::SLEEP, $text, $pauses, PREG_SET_ORDER) === false) {
            return INF;
        }

        return array_sum(array_map(
            static fn (array $pause): float => (float) $pause[1] * (self::UNIT_SECONDS[$pause[2]] ?? 1),
            $pauses,
        ));
    }

    /**
     * Whether the segment runs a test, a check or a build; one that mends what it finds, such as a formatter, does not.
     */
    private static function isTestOrBuild(SegmentEffect $segment): bool
    {
        if (in_array(Action::Edit, $segment->actions, true)) {
            return false;
        }

        return in_array(Action::Verification, $segment->actions, true)
            || in_array(Action::Build, $segment->actions, true);
    }
}
