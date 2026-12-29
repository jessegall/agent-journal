<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Plans;
use Domain\Plans\PlanFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The plans as other domains look them up.
 *
 * @extends ResourceApi<PlanContract, PlanFilters>
 */
#[Scoped]
#[Bind(Plans\PlansApi::class)]
interface PlansApi extends ResourceApi {}
