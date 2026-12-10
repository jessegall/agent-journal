<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Deprecated\Records\Data\TextSectionPage;
use App\Deprecated\Support\Data\TextExcerpt;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a record page read on request beside the record, each only when the page asked for it by reloading with its
 * query: where one comment points, the sections of a version of the text, and a part of its lines.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordViewsData extends Data
{
    public function __construct(
        public readonly RecordCommentLocation|TextCommentLocation|Optional $commentLocation = new Optional(),
        public readonly TextSectionPage|Optional $textSections = new Optional(),
        public readonly TextExcerpt|Optional $textPiece = new Optional(),
    ) {}
}
