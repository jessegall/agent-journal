<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The fingerprint of the contents its owner saw and agreed to lose with the storage.
 */
final class DeleteProjectStorageData extends JournalData
{
    public function __construct(
        #[Filled]
        public readonly string $agreedDigest,
    ) {}
}
