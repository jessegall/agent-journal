<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use Spatie\LaravelData\Data;
use App\Web\Creation\SurfaceContext;

interface ContextWindowBuilder
{
    public function build(SurfaceContext $context): Data;
}
