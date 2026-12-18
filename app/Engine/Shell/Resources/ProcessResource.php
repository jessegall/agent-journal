<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A process as it is sent out: its output left out until it finished.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProcessResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $runId
     * @param  string  $toolCallId
     * @param  string  $command
     * @param  ProcessStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  class-string<Driver>  $driver
     * @param  Option<string>  $output
     * @param  Option<string>  $name
     * @param  Option<int>  $exitCode
     * @param  Option<string>  $workingFolder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $runId,
        public readonly string $toolCallId,
        public readonly string $command,
        public readonly ProcessStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        public readonly Option $output = new None(),
        public readonly Option $name = new None(),
        public readonly Option $exitCode = new None(),
        public readonly Option $workingFolder = new None(),
    ) {}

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
}
