<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Records\Dtos\Support\IdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Report;
use PhpOption\Option;

/**
 * The shared, published report of this id; none when there is no such report.
 *
 * @extends AbstractResolver<Option<Report>>
 */
final class SharedReportResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<Option<Report>>  $report
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Scoped(ReportResolver::SHARED_PUBLISHED)]
        private readonly ReportResolver $report,

    ) {}

    /**
     * The resolver of the shared, published report of this id.
     */
    public static function withId(string $id): self
    {
        $selection = new IdSelection($id);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Report>
     */
    protected function resolveValue(): Option
    {
        return $this->report->resolve();
    }
}
