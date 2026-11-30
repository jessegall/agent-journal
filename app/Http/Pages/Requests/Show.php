<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Requests\ShowFields as RequestPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<RequestPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Command request';

    protected const string FIELDS = RequestPageDataFields::class;
}
