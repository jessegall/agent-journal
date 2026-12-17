<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Images view with no image open, and the profiles without an image beside it.
 */
#[TypeScript]
#[Route('/toolkits', 'toolkits.index')]
final class ToolkitsIndexPage extends ImagesPageLayout {}
