<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Dtos\Support\RecordPageSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * How many reports shared with the caller still want attention, read as the total of a one-report page.
 *
 * @extends AbstractResolver<int>
 */
final class OpenReportCountResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<LengthAwarePaginator<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(ReportResolver::OPEN_FOR_CALLER, new PageScope('page'))]
        private readonly ReportResolver $reports,

    ) {}

    /**
     * The resolver of the count of open reports now.
     */
    public static function now(): self
    {
        $page = new RecordPage(1, 1);
        $selection = new RecordPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): int
    {
        return $this->reports->resolve()->total();
    }
}
