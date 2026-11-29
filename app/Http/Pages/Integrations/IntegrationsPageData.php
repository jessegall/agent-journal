<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Connections\IntegrationsEnabledCheck;
use App\Web\Attributes\PermissionGated;
use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

/**
 * The Integrations page, drawn from its declared list-and-reader layout.
 */
#[PermissionGated(IntegrationsEnabledCheck::class)]
final class IntegrationsPageData extends LayoutPageData
{
    /** @use Buildable<IntegrationsPageDataFields> */
    use Buildable;

    protected const string FIELDS = IntegrationsPageDataFields::class;
}
