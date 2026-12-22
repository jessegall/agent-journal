<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Images tab with no image open: every image by name.
 */
#[TypeScript]
#[Route('/images', 'toolkits.images.index')]
final class ImagesIndexPage extends ImagesPageLayout {}
