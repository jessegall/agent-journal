<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ImagesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Images tab with no image open, and the profiles without an image beside it.
 */
#[TypeScript]
#[Route('/toolkits/images', 'profiles.images')]
final class ImagesPage extends ImagesPageLayout {}
