<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The yes of the owner, for one machine, its key and its first meeting.
 */
final class YesData extends JournalData
{
    public function __construct(
        public readonly string $machine,
        public readonly string $meeting,
        public readonly string $key,
        #[MapOutputName('signed_at')]
        public readonly int $signedAt,
    ) {}
}
