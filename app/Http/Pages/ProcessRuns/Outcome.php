<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\ProcessRuns\OutcomeFields as RunOutcomePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Outcome extends RecipePage
{
    /**
     * @use Buildable<RunOutcomePageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Run outcome';

    protected const string FIELDS = RunOutcomePageDataFields::class;
}
