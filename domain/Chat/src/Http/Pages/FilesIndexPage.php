<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\FilesPageLayout;
use Domain\Chat\Http\Requests\FileIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files list alone.
 */
#[TypeScript]
#[Route('/files', 'files.index')]
#[PageRequest(FileIndexRequest::class)]
final class FilesIndexPage extends FilesPageLayout {}
