<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitImageIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Images tab with no image open: every image by name.
 */
#[TypeScript]
#[Route('/images', 'toolkits.images.index')]
#[PageRequest(ToolkitImageIndexRequest::class)]
final class ImagesIndexPage extends ImagesPageLayout {}
