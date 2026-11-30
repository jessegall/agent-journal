<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Profiles\IndexFields as ProfilesPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<ProfilesPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Profiles';

    protected const string FIELDS = ProfilesPageDataFields::class;
}
