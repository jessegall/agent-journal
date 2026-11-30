<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Handbook\Http\Pages;

use App\Web\Creation\Buildable;
use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class EntryPageData extends RecipePage
{
    /** @use Buildable<EntryPageDataFields> */
    use Buildable;

    protected const string FIELDS = EntryPageDataFields::class;
}
