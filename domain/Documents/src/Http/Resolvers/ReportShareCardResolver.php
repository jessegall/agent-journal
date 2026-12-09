<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * The filed reports among the ids, with only what their share cards show.
 *
 * @extends AbstractResolver<Collection<int, Report>>
 */
final class ReportShareCardResolver extends AbstractResolver
{
    /**
     * @param  ReportResolver<Collection<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ReportResolver::FILED_SHARE_CARDS)]
        private readonly ReportResolver $reports,

    ) {}

    /**
     * The resolver of the cards of these ids.
     *
     * @param  list<string>  $ids
     */
    public static function of(array $ids): self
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
