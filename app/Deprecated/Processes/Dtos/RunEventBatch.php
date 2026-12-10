<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\RunEvent;

/**
 * A batch of a run's spooled events in their order, as a run-events command carries it.
 *
 * @deprecated
 */
final class RunEventBatch extends Dto
{
    /**
     * @param  list<RunEvent>  $events
     */
    public function __construct(
        #[DataCollectionOf(RunEvent::class)]
        public readonly array $events,
    ) {}
}
