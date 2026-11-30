<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Http\Components\Page\RecipePage;
use Domain\Sequences\Http\Pages\Sequences\ShowFields as SequencePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<SequencePageDataFields> */
    use Buildable;

    protected const string TITLE = 'Sequence';

    protected const string FIELDS = SequencePageDataFields::class;
}
