<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Toolkits;
use Domain\Toolkits\ImageFilters;
use Illuminate\Container\Attributes\Bind;

/**
 * The images of toolkits, as other domains reach them.
 *
 * @extends ResourceApi<ToolkitImageContract, ImageFilters>
 */
#[Bind(Toolkits\ToolkitsApi::class)]
interface ToolkitsApi extends ResourceApi {}
