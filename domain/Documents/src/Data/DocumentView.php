<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublication;
use Domain\Documents\Dtos\Publication;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document with the text of its current revision.
 */
#[TypeScript]
final class DocumentView extends Data
{
    use IncludesPublication;

    public function __construct(
        #[Hidden]
        public readonly Publication $publication,
        public readonly string $revision,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
