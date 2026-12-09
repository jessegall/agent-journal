<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\IdList;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Support\Collection;

/**
 * The plans among the ids, with only what their share cards show.
 *
 * @extends AbstractResolver<Collection<int, Plan>>
 */
final class PlanShareCardResolver extends AbstractResolver
{
    /**
     * @param  PlanResolver<Collection<int, Plan>>  $plans
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(PlanResolver::SHARE_CARDS_AMONG)]
        private readonly PlanResolver $plans,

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

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Plan>
     */
    protected function resolveValue(): Collection
    {
        return $this->plans->resolve();
    }
}
