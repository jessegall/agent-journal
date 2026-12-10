<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Records\Pages\Data\RecordCard;
use Domain\Comments\Contracts\CommentView;
use Domain\Comments\Enums\CommentType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment about the whole record, as a list shows it.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordCommentView extends Data implements CommentView
{
    #[Computed]
    #[LiteralTypeScriptType("'record'")]
    public CommentType $type {
        get => CommentType::Record;
    }

    public function __construct(
        public readonly RecordCard $target,
        public readonly CommentDetail $comment,
    ) {}
}
