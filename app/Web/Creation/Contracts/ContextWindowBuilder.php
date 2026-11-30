<?php

declare(strict_types=1);

namespace App\Web\Creation\Contracts;

use App\Http\Components\Native\NativeWindow;
use App\Web\Creation\SurfaceContext;

interface ContextWindowBuilder
{
    public function build(SurfaceContext $context): NativeWindow;
}
