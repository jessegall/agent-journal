<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Sharing\IndexFields as ShareListPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<ShareListPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Shares';

    protected const string FIELDS = ShareListPageDataFields::class;
}
