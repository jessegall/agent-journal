<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Integrations\IndexFields as IntegrationsPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Connections\IntegrationsEnabledCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;

/**
 * The Integrations page, drawn from its declared list-and-reader layout.
 */
#[PermissionGated(IntegrationsEnabledCheck::class)]
#[TypeScript]
final class Index extends RecipePage
{
    /** @use Buildable<IntegrationsPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Integrations';

    protected const string FIELDS = IntegrationsPageDataFields::class;
}
