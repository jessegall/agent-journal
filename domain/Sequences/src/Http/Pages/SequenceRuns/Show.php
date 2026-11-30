<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Sequences\Http\Pages\SequenceRuns\ShowFields as SequenceRunPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<SequenceRunPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Sequence run';

    protected const string FIELDS = SequenceRunPageDataFields::class;
}
