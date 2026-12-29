<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactSourceData;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactSourceRequest;
use Domain\Artifacts\Http\Resolvers\SourceReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The source of one version of an artifact, as text.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(ArtifactSourceRequest::class)]
#[Route('/artifacts/{artifact}/versions/{version}/source', 'artifacts.source', middleware: [
    KeepScreenPageApart::class,
])]
final class ArtifactSourcePage extends ArtifactPageLayout
{
    #[Hidden, FromContainer(ArtifactSourceRequest::class)]
    public ArtifactSourceRequest $sourceRequest;

    #[Hidden, FromContainer(SourceReader::class)]
    public SourceReader $sources;

    /**
     * The files, the open one as text, and what the screens leave out.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|ArtifactSourceData $source {
        get => $this->followed(
            fn (): ArtifactSourceData => $this->sources->sourceOf(
                $this->request->record(),
                $this->request->versionNumber(),
                $this->sourceRequest->fileNumber(),
            ),
            [ArtifactEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/Source';
    }

    #[Override]
    protected function readLine(): ArtifactLineData
    {
        return $this->reader->lineOf($this->request->record(), $this->request->versionNumber());
    }
}
