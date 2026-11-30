<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ShelfLayoutPageData extends RecipePage
{
    /** @use \App\Web\Creation\Buildable<ShelfLayoutPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = ShelfLayoutPageDataFields::class;
}
