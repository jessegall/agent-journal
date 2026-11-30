<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Data;

use App\Web\Creation\Buildable;
use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One collection of notes, named by its month, with the notes written in it.
 */
#[TypeScript]
final class CollectionPageData extends RecipePage
{
    /** @use Buildable<CollectionPageDataFields> */
    use Buildable;

    protected const string FIELDS = CollectionPageDataFields::class;
}
