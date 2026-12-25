<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A process that holds a place in line, with what it does now.
 */
final class RunningProcessData extends JournalData
{
    /**
     * @param  string  $processId
     * @param  string  $actorId
     * @param  string  $name  the words the process is shown by
     * @param  ProcessActivityData  $activity
     * @param  Option<string>  $lastLine  the last line it printed, as far as the journal has that
     * @param  Option<int>  $number
     */
    public function __construct(
        #[Ulid]
        public readonly string $processId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly ProcessActivityData $activity,
        public readonly Option $lastLine,
        public readonly Option $number = new None(),
    ) {}
}
