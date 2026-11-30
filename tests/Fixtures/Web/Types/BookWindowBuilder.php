<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Agents\Activity\Data\ActivityPaneData;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;

final class BookWindowBuilder implements ContextWindowBuilder
{
    public function build(SurfaceContext $context): ActivityPaneData
    {
        return ActivityPaneData::from(['items' => [], 'fullUrl' => $context->visit()->getPathInfo()]);
    }
}
