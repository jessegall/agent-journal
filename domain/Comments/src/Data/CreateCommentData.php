<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Comments\Attributes\CommentableRecord;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new comment is made with.
 */
final class CreateCommentData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(4000)]
        public readonly string $text,
        #[Max(64), RecordReferenceText, CommentableRecord]
        public readonly string $record,
    ) {}
}
