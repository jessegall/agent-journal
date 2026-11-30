<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\ProcessRuns\ShowFields as RunPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<RunPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Run';

    protected const string FIELDS = RunPageDataFields::class;
}
