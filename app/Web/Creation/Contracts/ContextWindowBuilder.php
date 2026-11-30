<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use App\Web\Creation\SurfaceContext;
use Spatie\LaravelData\Data;

interface ContextWindowBuilder
{
    /** The typed data of the window this builder reads for the visit. */
    public function build(SurfaceContext $context): Data;
}
