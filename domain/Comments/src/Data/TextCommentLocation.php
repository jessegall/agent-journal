<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Support\Data\TextExcerpt;
use Domain\Comments\Enums\CommentType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a text comment leads: the record, the place in its text and the lines around it from the version it was left
 * on.
 *
 * @deprecated
 */
#[TypeScript]
final class TextCommentLocation extends Data
{
    #[Computed]
    #[LiteralTypeScriptType("'text'")]
    public CommentType $type {
        get => CommentType::Text;
    }

    public function __construct(
        public readonly RecordCard $target,
        public readonly TextAnchor $anchor,
        public readonly TextExcerpt $piece,
    ) {}
}
