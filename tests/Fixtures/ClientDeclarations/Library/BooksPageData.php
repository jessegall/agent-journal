<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class BooksPageData extends RecipePage
{
    /** @use \App\Web\Creation\Buildable<BooksPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = BooksPageDataFields::class;
}
