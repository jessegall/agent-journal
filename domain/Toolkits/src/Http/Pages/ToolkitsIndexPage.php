<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolkitCataloguePageLayout;
use Domain\Toolkits\Http\Requests\ToolkitIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Toolkits tab with no toolkit open: the toolkits of the catalogue.
 */
#[TypeScript]
#[Route('/toolkits', 'toolkits.index')]
#[PageRequest(ToolkitIndexRequest::class)]
final class ToolkitsIndexPage extends ToolkitCataloguePageLayout {}
