<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use Domain\Comments\Data\RecordCommentsSectionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report's Text tab: whether it is shared publicly, and its comments.
 */
#[TypeScript]
final class ReportTextTabData extends Data
{
    public function __construct(
        public readonly bool $isPublic,
        public readonly RecordCommentsSectionData $comments,
    ) {}
}
