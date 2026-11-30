<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\AskInbox\ShowFields as AskPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /**
     * @use Buildable<AskPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Ask';

    protected const string FIELDS = AskPageDataFields::class;
}
