<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Page\RecipePage;
use Domain\Plans\Http\Pages\Plans\ShowFields as PlanPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<PlanPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Plan';

    protected const string FIELDS = PlanPageDataFields::class;
}
