<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolsPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitToolsRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tools tab on its own: every tool, with no tool chosen.
 */
#[TypeScript]
#[Route('/toolkits/tools', 'toolkits.tools')]
#[PageRequest(ToolkitToolsRequest::class)]
final class ToolsPage extends ToolsPageLayout {}
