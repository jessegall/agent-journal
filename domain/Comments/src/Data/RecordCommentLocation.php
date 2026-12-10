<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Support\Data\TextSelection;
use Domain\Comments\Enums\CommentType;
use Domain\Comments\Exceptions\CommentUnavailable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a whole-record comment leads: the record itself.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordCommentLocation extends Data
{
    #[Computed]
    #[LiteralTypeScriptType("'record'")]
    public CommentType $type {
        get => CommentType::Record;
    }

    public function __construct(
        public readonly RecordCard $target,
    ) {}

    /**
     * Where a comment on the whole record stands: the record itself, which has no part to select.
     *
     * @throws CommentUnavailable when a part is selected
     */
    public static function wholeRecordLocation(
        RecordCard $card,
        TextSelection $selection,
        string $commentId,
    ): self {
        if (! $selection->isOutlineOnly()) {
            throw CommentUnavailable::selectionOnWholeRecord($commentId);
        }

        return new self($card);
    }
}
