<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final readonly class RecentNotesPageBuilder implements ContextPageBuilder
{
    public function build(SurfaceContext $context): RecentNotesPage
    {
        return RecentNotesPage::showing(TextsLayout::of('notes', []));
    }
}
