<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props of a record's comments part beside its comments: the record they are on, the revision a new comment is on
 * and who has read it.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordCommentsSectionData extends Data
{
    public function __construct(
        public readonly string $target,
        public readonly RecordViewsData|Optional $reads = new Optional(),
        public readonly string|Optional $version = new Optional(),
    ) {}

    /**
     * One version of a record, with who read it.
     */
    public static function ofVersion(string $target, RecordViewsData $reads, string $version): self
    {
        return new self($target, $reads, $version);
    }
}
