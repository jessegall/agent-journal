<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Profiles\ShowFields as ProfilePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /** @use Buildable<ProfilePageDataFields> */
    use Buildable;

    protected const string TITLE = 'Profile';

    protected const string FIELDS = ProfilePageDataFields::class;
}
