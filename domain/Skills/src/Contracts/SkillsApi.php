<?php

declare(strict_types=1);

namespace Domain\Skills\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Skills;
use Domain\Skills\SkillFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skills, as other domains reach them.
 *
 * @extends ResourceApi<SkillContract, SkillFilters>
 */
#[Scoped]
#[Bind(Skills\SkillsApi::class)]
interface SkillsApi extends ResourceApi {}
