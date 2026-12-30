<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Screens\Attributes\ParentPage;
use Domain\Artifacts\Events\ArtifactChoiceEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\SystemHeadData;
use Domain\Artifacts\Http\Pages\ArtifactShowPage;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A tab with an address below the design system it shows.
 */
#[ParentPage(ArtifactShowPage::class)]
abstract class SystemTabPageLayout extends ArtifactPageLayout
{
    #[Hidden, FromContainer(SystemReader::class)]
    public SystemReader $systemReader;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    /**
     * The tabs of the design system and the version they show.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|SystemHeadData $systemHead {
        get => $this->followed(
            fn (): SystemHeadData => $this->systemReader->headOf(
                $this->request->record(),
                $this->viewer->actor(),
                $this->openTab(),
            ),
            [ArtifactVersionEvent::class, ArtifactChoiceEvent::class],
        );
    }

    /**
     * The key of the tab the page is.
     */
    abstract protected function openTab(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function readLine(): ArtifactLineData
    {
        return $this->reader->lineOf($this->request);
    }
}
