<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Projects\CheckoutSources;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives where the files of the checkout each project was found by are, by the id of the project.
 *
 * @extends ResultFormat<Collection<string, MountSource>>
 */
#[Bind(CheckoutSources::class)]
interface CheckoutSourceFormat extends ResultFormat {}
