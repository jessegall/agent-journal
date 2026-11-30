<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Http\Windows\ActivityWindow;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;

final class BookWindowBuilder implements ContextWindowBuilder
{
    public function build(SurfaceContext $context): ActivityWindow
    {
        return ActivityWindow::from([
            'key' => 'book',
            'props' => ['items' => [], 'fullUrl' => $context->visit()->getPathInfo()],
        ]);
    }
}
