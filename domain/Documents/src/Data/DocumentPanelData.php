<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document as a side panel or the split beside the chat shows it: its title, number and revision, and its current
 * text as safe HTML.
 */
#[TypeScript]
final class DocumentPanelData extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly string $revision,
        public readonly string $createdAt,
        public readonly string $bodyHtml,
    ) {}
}
