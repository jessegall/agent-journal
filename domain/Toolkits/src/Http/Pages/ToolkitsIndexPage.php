<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolkitsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The catalogue alone.
 */
#[TypeScript]
#[Route('/toolkits', 'toolkits.index')]
final class ToolkitsIndexPage extends ToolkitsPageLayout {}
