<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One segment of a shell call as the chat shows it: its text, how long it ran and the code it ended with.
 */
#[TypeScript]
final class ChatShellSegmentData extends JournalData
{
    /**
     * The milliseconds per second.
     */
    private const int MILLISECONDS_PER_SECOND = 1000;

    /**
     * @param  string  $text
     * @param  bool  $isRunning
     * @param  Option<int>  $milliseconds  how long the segment ran; none until it stopped
     * @param  Option<int>  $exitCode  none until it stopped
     */
    public function __construct(
        public readonly string $text,
        public readonly bool $isRunning,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $milliseconds,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $exitCode,
    ) {}

    /**
     * The segment the time of a wrapped segment shows.
     */
    public static function fromShellSegmentTime(ShellSegmentTime $time): self
    {
        $isRunning = $time->startedAt->isDefined() && $time->stoppedAt->isEmpty();

        return new self($time->text, $isRunning, self::millisecondsOf($time), $time->exitCode);
    }

    /**
     * How many milliseconds a segment ran, or none until it started and stopped.
     *
     * @param  ShellSegmentTime  $time
     * @return Option<int>
     */
    private static function millisecondsOf(ShellSegmentTime $time): Option
    {
        $hasRun = $time->startedAt->isDefined() && $time->stoppedAt->isDefined();

        if (! $hasRun) {
            return None::create();
        }

        $seconds = $time->stoppedAt->get() - $time->startedAt->get();

        return new Some((int) round($seconds * self::MILLISECONDS_PER_SECOND));
    }
}
