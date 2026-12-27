<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The installed Journal's worker digest and, when requested, the complete replacement script.
 */
final class MachineWorkerUpdateData extends JournalData
{
    /**
     * @param  string  $digest
     * @param  Option<string>  $script
     */
    public function __construct(public readonly string $digest, public readonly Option $script = new None()) {}
}
