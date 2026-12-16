<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of a waiting delivery as the page showed it, so a second press resumes nothing twice.
 */
final class DeliveryVersionData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}
}
