<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Documents\Http\Pages\Documents\IndexFields as LibraryPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<LibraryPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Documents';

    protected const string FIELDS = LibraryPageDataFields::class;
}
