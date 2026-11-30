<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\AskInbox\ShowFields as AskPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
