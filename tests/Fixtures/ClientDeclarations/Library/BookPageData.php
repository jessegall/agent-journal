<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class BookPageData extends RecipePage
{
    /** @use \App\Web\Creation\Buildable<BookPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = BookPageDataFields::class;
}
