<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Attributes\DiffersPerPage;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Events\ArtifactChoiceEvent;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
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
            fn (): ArtifactSheetData => $this->reader->sheetOf($this->request),
            $this->sheetSignals(),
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
        get => $this->followed($this->readSystem(...), $this->systemSignals());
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
     * The events that change the screens: a newer version only on a page that stays on none.
     *
     * @return list<class-string>
     */
    private function sheetSignals(): array
    {
        if ($this->request->namesVersion()) {
            return [ArtifactScreenEvent::class];
        }

        return [ArtifactScreenEvent::class, ArtifactVersionEvent::class];
    }

    /**
     * The events that change the page of a design system; none for another artifact, which has no such page.
     *
     * @return list<class-string>
     */
    private function systemSignals(): array
    {
        if ($this->request->record()->type->isNot(ArtifactType::System) || $this->request->namesScreen()) {
            return [];
        }

        return [ArtifactScreenEvent::class, ArtifactVersionEvent::class, ArtifactChoiceEvent::class];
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
        if ($this->request->isOverview()) {
            return $this->reader->lineOf($this->request);
        }

        $open = $this->request->screens()[$this->request->screenNumber() - 1] ?? null;

        return $this->reader->lineOf($this->request, Option::fromValue($open));
    }
}
