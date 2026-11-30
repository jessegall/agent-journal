<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\ProcessRuns\IndexFields as RunListPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<RunListPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Runs';

    protected const string FIELDS = RunListPageDataFields::class;
}
