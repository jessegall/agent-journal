<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\RecordReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Dtos\Support\DocumentReferenceSelection;
use Domain\Documents\Models\Report;

/**
 * The shared, published report a reference names, by number or id; a reference no such report has is refused as a missing report.
 *
 * @extends AbstractResolver<Report>
 *
 * @deprecated
 */
final class PublishedReportResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<Report>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private readonly ReportResolver $report,

        // ----------[ Dependencies ]----------

        private readonly DocumentReferenceSelection $page,

    ) {}

    /**
     * The resolver of the published report this reference names.
     */
    public static function of(int|string $reference): self
    {
        $text = (string) $reference;
        $selection = new DocumentReferenceSelection($text);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): Report
    {
        return $this->report->withReference(RecordReference::idOrNumber($this->page->reference))->sharedPublished()->resolve();
    }
}
