<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublication;
use Domain\Documents\Dtos\Publication;
use Domain\Documents\Models\Report;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One report with its text.
 *
 * @deprecated
 */
#[TypeScript]
final class ReportView extends Data
{
    use IncludesPublication;

    public function __construct(
        #[Hidden]
        public readonly Publication $publication,
        public readonly CarbonImmutable $filedAt,
    ) {}

    /**
     * A report as its page shows it: its text, who filed it and its attention.
     */
    public static function ofReport(Report $report): self
    {
        $reportResource = $report->asResource();

        return new self(
            new Publication(
                $reportResource->id,
                (string) $reportResource->number,
                $reportResource->publicationText,
                $reportResource->creator,
                $reportResource->attention,
            ),
            $reportResource->filedAt,
        );
    }
}
