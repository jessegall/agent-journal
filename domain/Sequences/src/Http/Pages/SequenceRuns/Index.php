<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\SequenceRuns;

use App\Http\Components\Page\RecipePage;
use Domain\Sequences\Http\Pages\SequenceRuns\IndexFields as SequenceRunsPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<SequenceRunsPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Runs';

    protected const string FIELDS = SequenceRunsPageDataFields::class;
}
