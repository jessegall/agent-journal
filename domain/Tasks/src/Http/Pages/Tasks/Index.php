<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Tasks\Http\Pages\Tasks\IndexFields as TasksPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<TasksPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Tasks';

    protected const string FIELDS = TasksPageDataFields::class;
}
