<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Sharing\GatewaysFields as GatewaySettingsPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Gateways extends RecipePage
{
    /** @use Buildable<GatewaySettingsPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Share gateways';

    protected const string FIELDS = GatewaySettingsPageDataFields::class;
}
