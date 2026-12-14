<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of integration accounts alone.
 */
#[TypeScript]
#[Route('/integrations', 'integrations.index')]
final class IntegrationsIndexPage extends IntegrationsPageLayout {}
