<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use App\Http\Components\Page\Page;
use App\Web\Creation\SurfaceContext;

interface ContextPageBuilder
{
    /** The page this builder makes for the visit. */
    public function build(SurfaceContext $context): Page;
}
