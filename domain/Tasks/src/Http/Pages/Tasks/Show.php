<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Tasks\Http\Pages\Tasks\ShowFields as TaskPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<TaskPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Task';

    protected const string FIELDS = TaskPageDataFields::class;
}
