<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use App\Http\Components\Native\NativeWindow;
use App\Web\Creation\SurfaceContext;

interface ContextWindowBuilder
{
    /** The window this builder makes for the visit. */
    public function build(SurfaceContext $context): NativeWindow;
}
