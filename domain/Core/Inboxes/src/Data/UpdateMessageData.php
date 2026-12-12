<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a message's body is changed to.
 */
final class UpdateMessageData extends JournalData
{
    public function __construct(
        #[Max(20000)]
        public readonly string $body,
    ) {}
}
