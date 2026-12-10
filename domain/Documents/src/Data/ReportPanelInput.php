<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The report a side panel shows, by its number.
 *
 * @deprecated
 */
#[TypeScript]
final class ReportPanelInput extends Data
{
    public function __construct(
        #[Regex('/^[1-9][0-9]{0,9}$/')]
        public readonly string $recordKey,
    ) {}

    public function number(): int
    {
        return (int) $this->recordKey;
    }
}
