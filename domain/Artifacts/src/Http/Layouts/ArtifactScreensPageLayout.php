<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Attributes\DiffersPerPage;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactSheetData;
use Domain\Artifacts\Http\Data\SystemPageData;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that shows the screens of one version.
 */
abstract class ArtifactScreensPageLayout extends ArtifactPageLayout
{
    /**
     * The open screen, or every one in its rows.
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|ArtifactSheetData $sheet {
        get => $this->followed(
            fn (): ArtifactSheetData => $this->reader->sheetOf(
                $this->request->record(),
                $this->request->versionNumber(),
                $this->request->screenNumber(),
                $this->request->isOverview(),
            ),
            [ArtifactEvent::class],
        );
    }

    #[Hidden, FromContainer(SystemReader::class)]
    public SystemReader $systemReader;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    /**
     * The page of a design system, in place of its screens side by side; none for another artifact.
     *
     * @var LiveProp|ClosureLazy|Option<SystemPageData>
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|Option $system {
        get => $this->followed($this->readSystem(...), [ArtifactEvent::class]);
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
     * @return Option<SystemPageData>
     */
    private function readSystem(): Option
    {
        $record = $this->request->record();
        $isShown = $record->type->is(ArtifactType::System) && ! $this->request->namesScreen() && $record->version > 0;

        return Option::when(
            $isShown,
            fn (): SystemPageData => $this->systemReader->pageOf($record, $this->viewer->actor()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function readLine(): ArtifactLineData
    {
        $request = $this->request;
        $open = Option::when(! $request->isOverview(), static fn (): int => $request->screenNumber());

        return $this->reader->lineOf($request->record(), $request->versionNumber(), $open);
    }
}
