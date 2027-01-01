<?php

declare(strict_types=1);

namespace Domain\Demos\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The containers made for a run.
 */
final class DemoContainersData extends JournalData
{
    /**
     * @param  int  $runNumber
     * @param  string  $appContainerId
     * @param  Option<string>  $relayContainerId
     */
    public function __construct(
        public readonly int $runNumber,
        public readonly string $appContainerId,
        public readonly Option $relayContainerId = new None(),
    ) {}

    /**
     * The values as their Data.
     *
     * @param  int  $runNumber
     * @param  string  $appContainerId
     * @param  Option<string>  $relayContainerId
     * @return static
     */
    public static function new(int $runNumber, string $appContainerId, Option $relayContainerId = new None()): static
    {
        return new static($runNumber, $appContainerId, $relayContainerId);
    }
}
