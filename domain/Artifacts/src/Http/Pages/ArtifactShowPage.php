<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Http\Layouts\ArtifactScreensPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactShowRequest;
use Domain\Artifacts\Models\Artifact;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The newest version of an artifact.
 */
#[TypeScript]
#[PageRequest(ArtifactShowRequest::class)]
#[Policy(Artifact::class, Authorize::Read)]
#[Route('/artifacts/{artifact}', 'artifacts.show', middleware: [KeepScreenPageApart::class])]
final class ArtifactShowPage extends ArtifactScreensPageLayout {}
