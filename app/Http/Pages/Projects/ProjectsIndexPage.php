<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page with no project chosen: the list alone, its slot showing where to start.
 */
#[TypeScript]
final class ProjectsIndexPage extends ProjectsPage {}
