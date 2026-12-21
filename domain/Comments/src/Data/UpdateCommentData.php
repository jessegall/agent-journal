<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Comments\Attributes\CommentableRecord;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a comment; a field left out is not changed.
 */
final class UpdateCommentData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(4000)]
        public readonly string|Optional $text = new Optional(),
        #[Max(64), RecordReferenceText, CommentableRecord]
        public readonly string|Optional $record = new Optional(),
        public readonly bool|Optional $isResolved = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $text = new Optional(),
        string|Optional $record = new Optional(),
        bool|Optional $isResolved = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
