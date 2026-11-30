<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use App\Http\Components\Page\RecipePage;
use App\Web\Creation\Buildable;
use Domain\Reminders\Http\Pages\Reminders\IndexFields as RemindersPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<RemindersPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Reminders';

    protected const string FIELDS = RemindersPageDataFields::class;
}
