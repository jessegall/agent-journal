<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\FilesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files list alone.
 */
#[TypeScript]
#[Route('/files', 'files.index')]
final class FilesIndexPage extends FilesPageLayout {}
