<?php

declare(strict_types=1);

namespace App\Web\Contracts;

use App\Web\Creation\SurfaceContext;

/** @template-covariant T */
interface PropertyResolver
{
    /** @return T */
    public function resolve(SurfaceContext $context): mixed;
}
