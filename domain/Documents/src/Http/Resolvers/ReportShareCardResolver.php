<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\IdList;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Support\Collection;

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

        #[Many]
        private readonly ReportResolver $reports,

        // ----------[ Dependencies ]----------

        private readonly RecordIdSelection $page,

    ) {}

    /**
     * The resolver of the cards of these ids.
     *
     * @param  string|list<string>  ...$ids
     */
    public static function of(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $selection = new RecordIdSelection($flatIds);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Report>
     */
    protected function resolveValue(): Collection
    {
        return $this->reports->filedShareCards($this->page->ids)->resolve();
    }
}
