<?php

declare(strict_types=1);

namespace App\Engine\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The digest of the contents the user saw and agreed to lose.
 */
final class DeleteScratchVolumeData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $agreedDigest,
    ) {}
}
