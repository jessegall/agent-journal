<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Enums\CheckStatus;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;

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
     * @param  string  $printed
     */
    public function __construct(
        public readonly bool $isStarted,
        public readonly Option $exitCode,
        public readonly int $elapsedMs,
        public readonly string $printed,
    ) {}

    /**
     * A program there was no time left to run.
     */
    public static function notStarted(): self
    {
        return new self(false, None::create(), 0, '');
    }

    /**
     * What the run says of the program: passed or failed when it ended by itself, interrupted when it was stopped or
     * killed, as nobody knows then.
     */
    public function status(): CheckStatus
    {
        if (! $this->isStarted) {
            return CheckStatus::NotRun;
        }

        return match ($this->exitCode->getOrElse(self::KILLED)) {
            0 => CheckStatus::Passed,
            self::KILLED => CheckStatus::Interrupted,
            default => CheckStatus::Failed,
        };
    }

    /**
     * Where the program's name led to; none when nothing on the PATH had it.
     *
     * @return Option<string>
     */
    public function resolvedPath(): Option
    {
        $firstLine = Str::before($this->printed, "\n");

        return Option::fromValue($firstLine, '');
    }

    /**
     * The end of what the program itself printed, within the bytes left for it.
     */
    public function output(int $bytesLeft): BoundedProgramOutput
    {
        $own = Str::after($this->printed, "\n");

        return BoundedProgramOutput::endOf($own, $bytesLeft);
    }
}
