<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Settings\IndexFields as SettingsPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<SettingsPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Settings';

    protected const string FIELDS = SettingsPageDataFields::class;
}
