<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of integration accounts alone.
 */
#[TypeScript]
#[Route('/integrations', 'integrations.index')]
#[PageRequest(IntegrationIndexRequest::class)]
final class IntegrationsIndexPage extends IntegrationsPageLayout {}
