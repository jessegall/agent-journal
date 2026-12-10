<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of projects alone.
 */
#[TypeScript]
final class ProjectsIndexPage extends ProjectsPageLayout {}
