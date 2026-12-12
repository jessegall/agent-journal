<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a comment; a field left out is not changed.
 */
final class UpdateCommentData extends JournalData
{
    public function __construct(
        #[Max(4000)]
        public readonly string|Optional $text = new Optional(),
        #[Max(64)]
        public readonly string|Optional $record = new Optional(),
    ) {}
}
