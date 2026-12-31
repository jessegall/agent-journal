<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * The turn of an agent that broke off: its run, the work it left, and when it is tried again or was given up.
 */
final class DroppedOutData extends JournalData
{
    /**
     * @param  string  $runId
     * @param  list<string>  $records  the work, each as type:id
     * @param  Option<string>  $dueAt  none when the last try was made
     * @param  Option<string>  $givenUpAt  none while a try is left
     */
    public function __construct(
        public readonly string $runId,
        public readonly array $records,
        public readonly Option $dueAt,
        public readonly Option $givenUpAt,
    ) {}
}
