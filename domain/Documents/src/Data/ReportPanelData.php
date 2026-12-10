<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Support\MarkdownText;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A report as a side panel shows it: its title, number and when it was filed, and its text as safe HTML.
 *
 * @deprecated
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

    public static function fromReportView(ReportView $view): self
    {
        return self::from([
            'number' => $view->number,
            'title' => $view->title,
            'filedAt' => $view->filedAt,
            'bodyHtml' => MarkdownText::body($view->body)->toSafeHtml(),
        ]);
    }
}
