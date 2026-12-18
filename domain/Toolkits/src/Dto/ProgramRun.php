<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\ProbeStatus;
use Illuminate\Support\Str;

/**
 * One run of a program in an image: how it exited, none when it was stopped or never ran, how long it took and what it
 * printed, the first line of which is where its name led to.
 */
final class ProgramRun extends JournalDto
{
    /**
     * The exit code of a program that was killed, such as for using more memory than it may.
     */
    private const int KILLED = 137;

    /**
     * @param  bool  $isStarted
     * @param  Option<int>  $exitCode
     * @param  int  $elapsedMs
     * @param  Option<string>  $printed  none for a program that never ran
     */
    public function __construct(
        public readonly bool $isStarted,
        public readonly Option $exitCode,
        public readonly int $elapsedMs,
        public readonly Option $printed = new None(),
    ) {}

    /**
     * A program there was no time left to run.
     */
    public static function notStarted(): self
    {
        return new self(false, None::create(), 0);
    }

    /**
     * The program's status: passed or failed when it ended by itself, interrupted when it was stopped or killed, as its
     * outcome is unknown then.
     */
    public function status(): ProbeStatus
    {
        if (! $this->isStarted) {
            return ProbeStatus::NotRun;
        }

        return match ($this->exitCode->getOrElse(self::KILLED)) {
            0 => ProbeStatus::Passed,
            self::KILLED => ProbeStatus::Interrupted,
            default => ProbeStatus::Failed,
        };
    }

    /**
     * Where the program's name led to; none when nothing on the PATH had it.
     *
     * @return Option<string>
     */
    public function resolvedPath(): Option
    {
        return $this->printed->flatMap(self::firstLineOf(...));
    }

    /**
     * The end of what the program itself printed, within the bytes left for it.
     */
    public function output(int $bytesLeft): BoundedProgramOutput
    {
        foreach ($this->printed as $printed) {
            $rest = Str::after($printed, "\n");

            return BoundedProgramOutput::endOf($rest, $bytesLeft);
        }

        return BoundedProgramOutput::nothing();
    }

    /**
     * The first line of the printed text; none when it is empty.
     *
     * @param  string  $printed
     * @return Option<string>
     */
    private static function firstLineOf(string $printed): Option
    {
        $firstLine = Str::before($printed, "\n");

        return Option::fromValue($firstLine);
    }
}
