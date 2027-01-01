<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Attributes\DiffersPerPage;
use Domain\Artifacts\Events\ArtifactChoiceEvent;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactSheetData;
use Domain\Artifacts\Http\Data\PlayData;
use Domain\Artifacts\Http\Data\SystemHeadData;
use Domain\Artifacts\Http\Data\SystemOverviewData;
use Domain\Artifacts\Http\Resolvers\PlayReader;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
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

    #[Hidden, FromContainer(PlayReader::class)]
    public PlayReader $playReader;

    /**
     * The Play button, for a person who may play what is shown when it has anything to play.
     *
     * @var ClosureLazy|Option<PlayData>
     */
    #[Computed, DiffersPerPage]
    public ClosureLazy|Option $play {
        get => Lazy::closure($this->readPlay(...));
    }

    /**
     * Why there is no Play button for what has something to play, in a few words.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed, DiffersPerPage]
    public ClosureLazy|Option $playBlocked {
        get => Lazy::closure($this->readPlayBlocked(...));
    }

    #[Hidden, FromContainer(SystemReader::class)]
    public SystemReader $systemReader;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    /**
     * The tabs of a design system and the version they show; none for another artifact.
     *
     * @var LiveProp|ClosureLazy|Option<SystemHeadData>
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|Option $systemHead {
        get => $this->followed(
            $this->readHead(...),
            $this->systemSignals([ArtifactVersionEvent::class, ArtifactChoiceEvent::class]),
        );
    }

    /**
     * How a design system looks, in place of its screens side by side; none for another artifact.
     *
     * @var LiveProp|ClosureLazy|Option<SystemOverviewData>
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|Option $system {
        get => $this->followed(
            $this->readOverview(...),
            $this->systemSignals([ArtifactScreenEvent::class, ArtifactVersionEvent::class, ArtifactChoiceEvent::class]),
        );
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
     * The events that change a part of a design system's page; none for another artifact, which has no such page.
     *
     * @param  list<class-string>  $signals
     * @return list<class-string>
     */
    private function systemSignals(array $signals): array
    {
        if ($this->isSystemPage()) {
            return $signals;
        }

        return [];
    }

    /**
     * Whether the page is that of a design system rather than of screens.
     */
    private function isSystemPage(): bool
    {
        return $this->request->isSystem() && ! $this->request->namesScreen() && ! $this->request->namesVersion();
    }

    /**
     * Whether there is a version of a design system to show.
     */
    private function showsSystem(): bool
    {
        return $this->isSystemPage() && $this->request->record()->version > 0;
    }

    /**
     * @return Option<PlayData>
     */
    private function readPlay(): Option
    {
        $artifact = $this->request->record();

        return $this->playReader->of($artifact, $this->request->screens(), $this->request->version());
    }

    /**
     * @return Option<string>
     */
    private function readPlayBlocked(): Option
    {
        return $this->playReader->blockedBy($this->request->record(), $this->request->version());
    }

    /**
     * @return Option<SystemHeadData>
     */
    private function readHead(): Option
    {
        return Option::when($this->showsSystem(), fn (): SystemHeadData => $this->systemReader->headOf(
            $this->request->record(),
            $this->viewer->actor(),
            'overview',
        ));
    }

    /**
     * @return Option<SystemOverviewData>
     */
    private function readOverview(): Option
    {
        return Option::when($this->showsSystem(), fn (): SystemOverviewData => $this->systemReader->overviewOf(
            $this->request->record(),
            $this->viewer->actor(),
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function readLine(): ArtifactLineData
    {
        if ($this->request->isOverview() || $this->showsSystem()) {
            return $this->reader->lineOf($this->request);
        }

        $open = $this->request->screens()[$this->request->screenNumber() - 1] ?? null;

        return $this->reader->lineOf($this->request, Option::fromValue($open));
    }
}
