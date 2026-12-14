<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of projects alone.
 */
#[TypeScript]
#[Route('/projects', 'projects.index')]
final class ProjectsIndexPage extends ProjectsPageLayout {}
