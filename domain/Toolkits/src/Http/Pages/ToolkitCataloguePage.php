<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolkitCataloguePageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Toolkits tab on its own: every toolkit, with no toolkit chosen.
 */
#[TypeScript]
#[Route('/toolkits/catalogue', 'toolkits.catalogue')]
final class ToolkitCataloguePage extends ToolkitCataloguePageLayout {}
