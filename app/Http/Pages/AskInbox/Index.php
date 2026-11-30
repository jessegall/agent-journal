<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\AskInbox\IndexFields as AskInboxPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
