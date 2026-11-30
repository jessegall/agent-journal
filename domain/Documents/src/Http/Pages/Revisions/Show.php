<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revisions;

use App\Http\Components\Page\RecipePage;
use Domain\Documents\Http\Pages\Revisions\ShowFields as RevisionPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<RevisionPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Revision';

    protected const string FIELDS = RevisionPageDataFields::class;
}
