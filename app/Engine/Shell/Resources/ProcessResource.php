<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\StopReason;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A process as it is sent out: its output left out until it finished.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProcessResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $runId
     * @param  string  $toolCallId
     * @param  Option<string>  $stopperActorId
     * @param  string  $command
     * @param  Option<string>  $output
     * @param  ProcessStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $name
     * @param  Option<int>  $exitCode
     * @param  Option<string>  $workingFolder
     * @param  Option<string>  $startedAt
     * @param  Option<string>  $stopRequestedAt
     * @param  ProcessType  $type
     * @param  Option<int>  $number
     * @param  Option<int>  $idleMinutes
     * @param  Option<StopReason>  $stopReason
     * @param  ProcessSource  $source
     * @param  Option<string>  $lookedAt
     * @param  Option<string>  $waitingSince
     * @param  Option<string>  $countedFrom
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $runId,
        public readonly string $toolCallId,
        public readonly Option $stopperActorId,
        public readonly string $command,
        public readonly Option $output,
        public readonly ProcessStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $name,
        public readonly Option $exitCode,
        public readonly Option $workingFolder,
        public readonly Option $startedAt,
        public readonly Option $stopRequestedAt,
        public readonly ProcessType $type,
        public readonly Option $number,
        public readonly Option $idleMinutes,
        public readonly Option $stopReason,
        public readonly ProcessSource $source,
        public readonly Option $lookedAt,
        public readonly Option $waitingSince,
        public readonly Option $countedFrom,
    ) {}

    /**
     * The moment its time counts from: its start, moved up by as long as it waited for something elsewhere.
     *
     * @return Option<string>
     */
    public function countsFrom(): Option
    {
        return $this->countedFrom->orElse($this->startedAt);
    }

    /**
     * The same process with this output; none for a process that printed nothing.
     *
     * @param  Option<string>  $output
     * @return self
     */
    public function withOutput(Option $output): self
    {
        return clone ($this, ['output' => $output]);
    }

    /**
     * The same process with only the last characters of its output.
     */
    public function withOutputEnd(int $characterLimit): self
    {
        $end = $this->output->map(static fn (string $output): string => mb_substr($output, -$characterLimit));

        return $this->withOutput($end);
    }

    /**
     * The same process with only the last lines of its output.
     */
    public function withLastLines(int $linesLimit): self
    {
        $lastLines = $this->output->map(self::lastLinesOf(?, $linesLimit));

        return $this->withOutput($lastLines);
    }

    /**
     * The last lines of a text, at most the limit, without the line breaks after them.
     */
    private static function lastLinesOf(string $printed, int $linesLimit): string
    {
        $lines = explode("\n", rtrim($printed));
        $lastLines = array_slice($lines, -$linesLimit);

        return implode("\n", $lastLines);
    }

    /**
     * Whether why the process was stopped is known.
     */
    public function isStopExplained(): bool
    {
        return $this->stopReason->isDefined();
    }
}
