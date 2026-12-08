<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Records\Contracts\ChangeSource;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Support\Collection;

/**
 * The plans made or changed in a window, each with its title, and its state.
 */
final readonly class PlanChangeSource implements ChangeSource
{
    /**
     * @param  PlanResolver<Collection<int, Plan>>  $plans
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(PlanResolver::CHANGED_BETWEEN, new Bind('from', 'window'), new Bind('until', 'window'))]
        private PlanResolver $plans,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach ($this->plans->resolve() as $plan) {
            $reference = "plan {$plan->number}";
            $changes[] = $plan->changeSince($from, $reference, "{$plan->title} ({$plan->status->value})");
        }

        return $changes;
    }
}
