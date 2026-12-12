<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new inbox is made with.
 */
final class CreateInboxData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
    ) {}
}
