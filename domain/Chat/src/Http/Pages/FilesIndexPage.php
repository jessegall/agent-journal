<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use Domain\Chat\Http\Layouts\FilesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files list alone.
 */
#[TypeScript]
final class FilesIndexPage extends FilesPageLayout {}
