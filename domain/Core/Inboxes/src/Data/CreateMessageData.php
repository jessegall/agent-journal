<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new message is written with: its body.
 */
final class CreateMessageData extends JournalData
{
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
    ) {}
}
