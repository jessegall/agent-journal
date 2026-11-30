<?php

declare(strict_types=1);

namespace App\Http\Pages\Runtimes;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Runtimes\IndexFields as RuntimeStatusPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<RuntimeStatusPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Runtimes';

    protected const string FIELDS = RuntimeStatusPageDataFields::class;
}
