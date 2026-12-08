<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Report;
use Illuminate\Support\Collection;

/**
 * The shared and published reports among these ids.
 *
 * @extends AbstractResolver<Collection<int, Report>>
 */
final class SharedReportResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<Collection<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(ReportResolver::SHARED_PUBLISHED)]
        private readonly ReportResolver $reports,

    ) {}

    /**
     * The resolver of the shared reports among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Report>
     */
    protected function resolveValue(): Collection
    {
        return $this->reports->resolve();
    }
}
