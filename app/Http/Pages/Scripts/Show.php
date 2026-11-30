<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Scripts\ShowFields as ProfileScriptPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /**
     * @use Buildable<ProfileScriptPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Profile script';

    protected const string FIELDS = ProfileScriptPageDataFields::class;
}
