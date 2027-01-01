<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Data\ChangeMachineLimitData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * Driver names and available resources read by the machine itself.
 */
final class MachineReadingData extends CommandData
{
    /**
     * @param  string  $workerId
     * @param  list<string>  $drivers
     * @param  int  $memoryMegabytes
     * @param  int  $freeMemoryMegabytes
     * @param  int  $freeDiskMegabytes
     * @param  list<string>  $started
     * @param  list<string>  $running
     * @param  list<string>  $stopped
     * @param  bool  $wantsUpdate
     * @param  list<MachinePreparationData>  $preparations
     * @param  Option<int>  $agentsAtOnce
     * @param  Option<string>  $workerDigest
     */
    public function __construct(
        #[Regex('/\A[a-f0-9]{32}\z/')]
        public readonly string $workerId,
        #[Max(16)]
        public readonly array $drivers,
        #[Min(0), Max(2147483647)]
        public readonly int $memoryMegabytes,
        #[Min(0), Max(2147483647)]
        public readonly int $freeMemoryMegabytes,
        #[Min(0), Max(2147483647)]
        public readonly int $freeDiskMegabytes,
        public readonly array $started = [],
        public readonly array $running = [],
        public readonly array $stopped = [],
        public readonly bool $wantsUpdate = false,
        #[Max(20)]
        #[DataCollectionOf(MachinePreparationData::class)]
        public readonly array $preparations = [],
        public readonly Option $agentsAtOnce = new None(),
        public readonly Option $workerDigest = new None(),
    ) {}

    /**
     * Additional limits on each reported driver name and the relationship between memory values.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'drivers' => ['present', 'array', 'list', 'max:16'],
            'drivers.*' => ['string', 'distinct', 'regex:/\A[a-z0-9-]{1,32}\z/'],
            'freeMemoryMegabytes' => ['required', 'integer', 'min:0', 'lte:memoryMegabytes'],
            'started' => ['sometimes', 'array', 'list', 'max:20'],
            'started.*' => ['string', 'distinct', 'ulid'],
            'running' => ['sometimes', 'array', 'list', 'max:100'],
            'running.*' => ['string', 'distinct', 'ulid'],
            'stopped' => ['sometimes', 'array', 'list', 'max:100'],
            'stopped.*' => ['string', 'distinct', 'ulid'],
            'agentsAtOnce' => ['sometimes', 'integer', 'min:1', 'max:'.ChangeMachineLimitData::MAX_AGENTS],
            'workerDigest' => ['sometimes', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }

    /**
     * The run identifiers whose launcher has started.
     *
     * @return list<string>
     */
    public function startedRunIds(): array
    {
        return array_map(strtolower(...), $this->started);
    }

    /**
     * The identifiers of the active launchers reported with the latest poll.
     *
     * @return list<string>
     */
    public function runningRunIds(): array
    {
        return array_map(strtolower(...), $this->running);
    }

    /**
     * The identifiers whose launchers stopped.
     *
     * @return list<string>
     */
    public function stoppedRunIds(): array
    {
        return array_map(strtolower(...), $this->stopped);
    }
}
