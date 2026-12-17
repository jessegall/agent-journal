<?php

declare(strict_types=1);

namespace App\Engine\Shell\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Shell\Enums\ProcessStatus;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  string  $command
     * @param  Option<string>  $output
     * @param  ProcessStatus  $status
     * @param  Option<string>  $name  none for a command of a shell line
     * @param  Option<int>  $exitCode  none while it runs, and for a command of a shell line
     * @param  Option<string>  $workingFolder  the folder its run worked in, when it is known
     * @param  class-string<Driver>  $driver  the driver of its run, which says where it runs
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $runId,
        public readonly string $command,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
        public readonly ProcessStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $name,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $exitCode,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $workingFolder,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
    ) {}

    /**
     * The same process with this output.
     */
    public function withOutput(string $output): self
    {
        return clone ($this, ['output' => new Some($output)]);
    }

    /**
     * The same process with only the last lines of its output.
     */
    public function withLastLines(int $linesLimit): self
    {
        $printed = rtrim($this->output->getOrElse(''));
        $lines = explode("\n", $printed);
        $lastLines = array_slice($lines, -$linesLimit);

        return $this->withOutput(implode("\n", $lastLines));
    }
}
