<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The document a side panel shows: by its number, as a link in a text names it, or by its id, as a search hit or a
 * chat card does.
 */
#[TypeScript]
final class DocumentPanelInput extends Data
{
    public function __construct(
        #[Regex('/^([1-9][0-9]{0,9}|[0-9a-hjkmnp-tv-z]{26})$/')]
        public readonly string $recordKey,
    ) {}

    public function number(): int
    {
        if ($this->hasRecordNumber()) {
            return (int) $this->recordKey;
        }

        return DocumentResolver::numberFor($this->recordKey)->resolve();
    }

    private function hasRecordNumber(): bool
    {
        return ctype_digit($this->recordKey);
    }
}
