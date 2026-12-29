<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Http\Layouts\ArtifactScreensPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactVersionPageRequest;
use Domain\Artifacts\Models\Artifact;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of an artifact, on an address of its own.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(ArtifactVersionPageRequest::class)]
#[Route('/artifacts/{artifact}/versions/{version}', 'artifacts.version', middleware: [KeepScreenPageApart::class])]
final class ArtifactVersionPage extends ArtifactScreensPageLayout {}
