<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Dtos\Support\ReportNumberSelection;
use Domain\Documents\Models\Report;
use Illuminate\Support\Collection;

/**
 * The shared, published reports with any of these numbers.
 *
 * @extends AbstractResolver<Collection<int, Report>>
 *
 * @deprecated
 */
final class NumberedReportResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<Collection<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ReportResolver $reports,

        // ----------[ Dependencies ]----------

        private readonly ReportNumberSelection $page,

    ) {}

    /**
     * The resolver of the reports with these numbers.
     *
     * @param  list<int>  $numbers
     */
    public static function among(array $numbers): self
    {
        $selection = new ReportNumberSelection($numbers);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Report>
     */
    protected function resolveValue(): Collection
    {
        return $this->reports->sharedPublished()->withAnyNumber($this->page->numbers)->resolve();
    }
}
