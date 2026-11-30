<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library\Http\Windows;

use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;
use Tests\Fixtures\ClientDeclarations\Library\BooksPaneData;

final readonly class BooksWindowBuilder implements ContextWindowBuilder
{
    public function build(SurfaceContext $context): BooksPaneData
    {
        return BooksPaneData::build()->titles(['Book previews'])->finish();
    }
}
