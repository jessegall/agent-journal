<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use Spatie\LaravelData\Data;
use App\Web\Creation\SurfaceContext;

interface ContextWindowBuilder
{
    /** The typed data of the window this builder reads for the visit. */
    public function build(SurfaceContext $context): Data;
}
