<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Why the journal refused the tool call a mark shows.
 */
final class RefuseChatMarkData extends JournalData
{
    public function __construct(
        #[Max(400)]
        public readonly string $reason,
    ) {}
}
