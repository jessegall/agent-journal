<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new comment is made with.
 */
final class CreateCommentData extends JournalData
{
    public function __construct(
        #[Max(4000)]
        public readonly string $text,
        #[Max(64)]
        public readonly string $record,
    ) {}
}
