<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Requests\ArtifactShowRequest;
use Domain\Artifacts\Http\Resolvers\ArtifactReader;
use Domain\Artifacts\Models\Artifact;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One artifact: who made the version it stands at, and its first screen in a frame.
 */
#[TypeScript]
#[PageRequest(ArtifactShowRequest::class)]
#[Policy(Artifact::class, Authorize::Read)]
#[Route('/artifacts/{artifact}', 'artifacts.show', middleware: [KeepScreenPageApart::class])]
final class ArtifactShowPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(ArtifactShowRequest::class)]
    public ArtifactShowRequest $request;

    #[Hidden, FromContainer(ArtifactReader::class)]
    public ArtifactReader $reader;

    /**
     * The title of the artifact.
     */
    #[Computed]
    public ClosureLazy|string $heading {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * Who made the version it stands at; none for an artifact without one.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $madeBy {
        get => DataResolver::lazyReadOf(fn (): Option => $this->reader->madeByOf($this->request->record()));
    }

    /**
     * The frame of its first screen; none for an artifact without one.
     *
     * @var ClosureLazy|Option<ScreenFrameData>
     */
    #[Computed]
    public ClosureLazy|Option $frame {
        get => DataResolver::lazyReadOf(fn (): Option => $this->reader->frameOf($this->request->record()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'artifacts/Show';
    }

    /**
     * The title of the artifact, for the browser's tab.
     */
    #[Override]
    public function title(): string
    {
        return $this->request->record()->title;
    }

    /**
     * The page has a header of its own.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }
}
