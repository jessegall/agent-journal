<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Data;

use App\Web\Creation\Buildable;
use App\Http\Components\Page\RecipePage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The notes the calling actor may see, by their text.
 */
#[TypeScript]
final class NotesPageData extends RecipePage
{
    /** @use Buildable<NotesPageDataFields> */
    use Buildable;

    protected const string FIELDS = NotesPageDataFields::class;
}
