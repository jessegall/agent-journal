<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Components\Page\RecipePage;
use Domain\Plans\Http\Pages\Plans\TaskFields as PlanTaskPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Task extends RecipePage
{
    /** @use Buildable<PlanTaskPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Plan task';

    protected const string FIELDS = PlanTaskPageDataFields::class;
}
