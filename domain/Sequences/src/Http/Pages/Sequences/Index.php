<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Sequences\Http\Pages\Sequences\IndexFields as SequenceIndexPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<SequenceIndexPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Sequences';

    protected const string FIELDS = SequenceIndexPageDataFields::class;
}
