<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Page\RecipePage;
use Domain\Plans\Http\Pages\Plans\IndexFields as PlansPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<PlansPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Plans';

    protected const string FIELDS = PlansPageDataFields::class;
}
