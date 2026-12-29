<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The program the journal wants on one machine, by its version and the digest of its list.
 */
final class ProgramChoiceData extends JournalData
{
    public function __construct(
        public readonly string $machine,
        public readonly string $meeting,
        public readonly string $version,
        public readonly string $list,
        #[MapOutputName('signed_at')]
        public readonly int $signedAt,
    ) {}
}
