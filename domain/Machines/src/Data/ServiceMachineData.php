<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * A machine that may run processes, as the connection service knows it.
 */
final class ServiceMachineData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        #[MapOutputName('events_from')]
        public readonly int $eventsFrom,
        #[MapOutputName('is_online')]
        public readonly bool $isOnline,
    ) {}
}
