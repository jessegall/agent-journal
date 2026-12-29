<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * The two doors as the connection service is told them: the name of the https one, and whether the own network is open.
 */
final class ServiceDoorsData extends JournalData
{
    /**
     * @param  Option<string>  $front
     * @param  bool  $network
     */
    public function __construct(
        public readonly Option $front,
        public readonly bool $network,
    ) {}
}
