<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Domain\Projects\Http\Requests\ProjectIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of projects alone.
 */
#[TypeScript]
#[Route('/projects', 'projects.index')]
#[PageRequest(ProjectIndexRequest::class)]
final class ProjectsIndexPage extends ProjectsPageLayout {}
