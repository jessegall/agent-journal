<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\AskInbox\IndexFields as AskInboxPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /**
     * @use Buildable<AskInboxPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Asks';

    protected const string FIELDS = AskInboxPageDataFields::class;
}
