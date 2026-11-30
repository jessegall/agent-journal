<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Http\Components\Page\RecipePage;
use Domain\Sequences\Http\Pages\Sequences\CreateFields as NewSequencePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Create extends RecipePage
{
    /** @use Buildable<NewSequencePageDataFields> */
    use Buildable;

    protected const string TITLE = 'New sequence';

    protected const string FIELDS = NewSequencePageDataFields::class;
}
