<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ShelfPageData extends RecipePage
{
    /** @use \App\Web\Creation\Buildable<ShelfPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = ShelfPageDataFields::class;
}
