<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report as a side panel shows it: its title, number and when it was filed, and its text as safe HTML.
 */
#[TypeScript]
final class ReportPanelData extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly CarbonImmutable $filedAt,
        public readonly string $bodyHtml,
    ) {}
}
