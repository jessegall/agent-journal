<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of integration accounts alone.
 */
#[TypeScript]
final class IntegrationsIndexPage extends IntegrationsPageLayout {}
