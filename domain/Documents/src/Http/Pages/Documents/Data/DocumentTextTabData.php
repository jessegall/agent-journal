<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use Domain\Comments\Data\RecordCommentsPartData;
use Domain\Documents\Data\DocumentCommentsPartData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document's Text tab: whether it is shared publicly, its lines with their comments, and its comments as a list.
 */
#[TypeScript]
final class DocumentTextTabData extends Data
{
    public function __construct(
        public readonly bool $isPublic,
        public readonly DocumentCommentsPartData $lines,
        public readonly RecordCommentsPartData $comments,
    ) {}
}
