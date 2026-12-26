<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Classifying\Dto\LineClassification;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Parsing\Dto\ShellLine;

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
     * A loop that sleeps between its rounds.
     */
    private const string SLEEP_LOOP = '/(?:^|[;&|({\n])\s*(?:while|until|for)\s.*?[;\n]\s*do\s(?:(?!\bdone\b).)*?\bsleep\s/s';

    /**
     * A pause of the line itself.
     */
    private const string SLEEP = '/(?:^|[;&|({\n]|\b(?:do|then|else)\s)\s*+sleep\s+(\d+(?:\.\d+)?)([smhd]?)/';

    /**
     * The seconds in each unit sleep takes.
     */
    private const array UNIT_SECONDS = [
        '' => 1,
        's' => 1,
        'm' => 60,
        'h' => 3600,
        'd' => 86400,
    ];

    /**
     * What the agent reads when the line is refused; none for a line it may run.
     *
     * @param  ShellLine  $line
     * @param  LineClassification  $classification
     * @return Option<string>
     */
    public static function reasonFor(ShellLine $line, LineClassification $classification): Option
    {
        $runText = RunText::of($line);

        if (self::mayPauseInLoop($runText) || self::pausedSecondsIn($runText) > self::PAUSE_SECONDS) {
            return Option::fromValue(__('agents.prompts.no_waiting'));
        }

        return self::processReasonFor($line, $classification);
    }

    /**
     * The refusal for a line that belongs in a process, including a child agent's line. A lint of single files does
     * not, as it ends within a second.
     *
     * @param  ShellLine  $line
     * @param  LineClassification  $classification
     * @return Option<string>
     */
    public static function processReasonFor(ShellLine $line, LineClassification $classification): Option
    {
        foreach ($classification->segments as $index => $segment) {
            if (self::isTestOrBuild($segment) && ! FileLintReader::isFileLint($line->segments[$index])) {
                return Option::fromValue(__('agents.prompts.start_as_process'));
            }
        }

        return new None();
    }

    /**
     * Whether the line sleeps in a loop. A line too long to search counts as one that does, as the guard must see all of it.
     */
    private static function mayPauseInLoop(string $text): bool
    {
        return str_contains($text, 'sleep') && preg_match(self::SLEEP_LOOP, $text) !== 0;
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
            static fn (array $pause): float => (float) $pause[1] * self::UNIT_SECONDS[$pause[2]],
            $pauses,
        ));
    }

    /**
     * Whether the segment runs a test, a check or a build; one that mends what it finds, such as a formatter, does not.
     */
    private static function isTestOrBuild(SegmentClassification $segment): bool
    {
        if (in_array(Action::Edit, $segment->actions, true)) {
            return false;
        }

        return in_array(Action::Verification, $segment->actions, true)
            || in_array(Action::Build, $segment->actions, true);
    }
}
