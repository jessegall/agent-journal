<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Data\EditorVersionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactVersionsRequest;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every kept version of an artifact.
 */
#[TypeScript]
#[Policy(Artifact::class, Authorize::Read)]
#[PageRequest(ArtifactVersionsRequest::class)]
#[Route('/artifacts/{artifact}/versions', 'artifacts.versions', middleware: [KeepScreenPageApart::class])]
final class ArtifactVersionsPage extends ArtifactPageLayout
{
    /**
     * The versions, the newest first.
     *
     * @var LiveProp|ClosureLazy|list<EditorVersionData>
     */
    #[Computed]
    #[DataCollectionOf(EditorVersionData::class)]
    public LiveProp|ClosureLazy|array $versions {
        get => $this->followed(
            fn (): array => $this->reader->versionsOf($this->request->record()),
            [ArtifactEvent::class],
        );
    }

    #[Override]
    public function component(): string
    {
        return 'artifacts/Versions';
    }

    #[Override]
    protected function readLine(): ArtifactLineData
    {
        return $this->reader->lineOf($this->request->record(), $this->request->versionNumber());
    }
}
