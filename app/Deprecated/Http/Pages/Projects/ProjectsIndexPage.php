<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects;

use App\Deprecated\Http\Layouts\Projects\ProjectsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page with no project chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectsIndexPage extends ProjectsPageLayout {}
