<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The digest of the files an agent would get now.
 */
final class ComparePublicationData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly string $currentDigest,
    ) {}
}
