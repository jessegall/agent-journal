<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use Domain\Comments\Data\RecordCommentsSectionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a document's comments are drawn with: the address a comment is posted to, and the record, revision and read
 * state they are about.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentCommentContextData extends Data
{
    public function __construct(
        public readonly string $commentAddress,
        public readonly RecordCommentsSectionData $comments,
    ) {}
}
