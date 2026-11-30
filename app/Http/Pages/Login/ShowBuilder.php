<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final class ShowBuilder implements ContextPageBuilder
{
    public function build(SurfaceContext $context): Show
    {
        return Show::build()->finish($context);
    }
}
