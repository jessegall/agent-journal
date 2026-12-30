<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\TitleExtensionReader;
use Closure;
use Domain\Artifacts\Events\ArtifactHeaderEvent;
use Domain\Artifacts\Http\Data\ArtifactHeadData;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Requests\ArtifactRequest;
use Domain\Artifacts\Http\Resolvers\ArtifactReader;
use Domain\Artifacts\Models\Artifact;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page about one artifact: its header and the version it shows.
 */
abstract class ArtifactPageLayout extends PageObject implements Screen
{
    #[Hidden, FromContainer(ArtifactRequest::class)]
    public ArtifactRequest $request;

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
     * The header: the title, its menu and the newest version.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ArtifactHeadData $head {
        get => $this->followed(
            fn (): ArtifactHeadData => $this->reader->headOf($this->request->record()),
            [ArtifactHeaderEvent::class],
        );
    }

    #[Hidden, FromContainer(TitleExtensionReader::class)]
    public TitleExtensionReader $titleExtensionReader;

    /**
     * What the domains add to the line under the header, such as the tags.
     *
     * @var LiveProp|ClosureLazy|list<ReaderTitleExtensionData>
     */
    #[Computed]
    #[DataCollectionOf(ReaderTitleExtensionData::class)]
    public LiveProp|ClosureLazy|array $titleExtensions {
        get => $this->followed(
            fn (): array => $this->titleExtensionReader->extensionsFor($this->artifactReference()),
            $this->titleExtensionReader->reloadSignals($this->artifactReference()),
        );
    }

    /**
     * The version the page shows, with the path to what is open.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|ArtifactLineData $line {
        get => $this->followed($this->readLine(...), [ArtifactHeaderEvent::class]);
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
     * The line of the version the page shows.
     */
    abstract protected function readLine(): ArtifactLineData;

    /**
     * The value, read again after each of those events of this artifact.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $read
     * @param  list<class-string>  $signals
     * @return LiveProp
     */
    final protected function followed(Closure $read, array $signals): LiveProp
    {
        return DataResolver::liveReadInRecord($read, $signals, $this->artifactReference());
    }

    /**
     * The artifact of the address.
     */
    private function artifactReference(): RecordReference
    {
        return RecordReference::to(Artifact::class, $this->request->recordId());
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
