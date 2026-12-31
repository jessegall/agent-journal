<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\EditorVersionData;
use App\Http\Data\PageActionData;
use App\Http\Menus\RecordMenu;
use App\Http\Menus\RecordShareMenuExtension;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Commands\TryStillScreenAgain\TryStillScreenAgainCommand;
use Domain\Artifacts\Contracts\ArtifactCommentsPlace;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Dto\IndexRow;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Http\Data\ArtifactHeadData;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactPreviewData;
use Domain\Artifacts\Http\Data\ArtifactSheetData;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Http\Data\ScreenRowData;
use Domain\Artifacts\Http\Data\ShownScreenData;
use Domain\Artifacts\Http\Requests\ArtifactRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Collection;

/**
 * Reads what the pages of an artifact show of one of its versions.
 */
final readonly class ArtifactReader
{
    public function __construct(
        private ActorNameReader $names,
        private UrlGenerator $urls,
        private StillRules $rules,
        private ArtifactDisk $disk,
        private Journal $journal,
    ) {}

    /**
     * The header of the artifact's pages.
     */
    public function headOf(Artifact $artifact): ArtifactHeadData
    {
        $share = RecordShareMenuExtension::share(RecordReference::of($artifact));

        return ArtifactHeadData::from([
            'title' => $artifact->title,
            'contextMenu' => RecordMenu::referenceOf($artifact),
            'newest' => $artifact->version,
            'newestHref' => $this->urls->route('artifacts.show', $artifact->id),
            'historyHref' => $this->urls->route('artifacts.versions', $artifact->id),
            'share' => $share->named(__('core.receivers.share.pill')),
            'commentsHref' => $this->commentsAddressOf($artifact),
            'isSystem' => $artifact->type->is(ArtifactType::System),
        ]);
    }

    /**
     * Where the comments on the artifact are read; none while nothing takes comments.
     *
     * @param  Artifact  $artifact
     * @return Option<string>
     */
    private function commentsAddressOf(Artifact $artifact): Option
    {
        foreach ($this->journal->extensions()->implementing(ArtifactCommentsPlace::class)->make() as $place) {
            return new Some($place->addressOf($artifact->id));
        }

        return new None();
    }

    /**
     * The line of the version: who made it, the path to what is open and what can be done with it.
     *
     * @param  ArtifactRequest  $request
     * @param  Option<ArtifactScreen>  $open  the screen that is open; none when none is
     * @return ArtifactLineData
     */
    public function lineOf(ArtifactRequest $request, Option $open = new None()): ArtifactLineData
    {
        $artifact = $request->record();
        $number = $request->versionNumber();
        $version = $request->version();
        $artifacts = BreadcrumbData::to(__('artifacts.domain.title'), $this->urls->route('artifacts.index'));
        $isInside = $open->isDefined() && count($request->screens()) > 1;
        $steps = [$artifacts];

        if ($isInside) {
            $steps[] = BreadcrumbData::to($artifact->title, $this->overviewHref($artifact, $number));
        }

        $here = $isInside ? $open->get()->title : $artifact->title;
        $hasVersion = $version->isDefined();

        $sourceHref = Option::when($hasVersion, fn (): string => $this->urls->route('artifacts.source', [
            $artifact->id,
            $number,
        ]));

        $screensHref = Option::when($hasVersion, fn (): string => $this->versionHref($artifact, $number));
        $shownVersion = $hasVersion ? $number : 0;

        return ArtifactLineData::from([
            'version' => $shownVersion,
            'madeBy' => $version->map($this->madeByOf(...)),
            'steps' => $steps,
            'here' => $here,
            'screensHref' => $screensHref,
            'sourceHref' => $sourceHref,
            'bringBack' => $this->bringBackOf($artifact, $number),
        ]);
    }

    /**
     * The open screen of the version, or every one in its rows.
     *
     * @param  ArtifactRequest  $request
     * @return ArtifactSheetData
     */
    public function sheetOf(ArtifactRequest $request): ArtifactSheetData
    {
        $artifact = $request->record();
        $number = $request->versionNumber();
        $screens = $request->screens();
        $total = count($screens);
        $position = min($request->screenNumber(), max(1, $total));

        if ($request->isOverview()) {
            $rows = $request->version()
                ->map(fn (ArtifactVersion $found): array => $this->rowsOf($artifact, $found, $screens))
                ->getOrElse([]);

            $backHref = Option::when($total > 1, fn (): string => $this->screenHref($artifact, $number, $position));

            return ArtifactSheetData::from([
                'total' => $total,
                'position' => 0,
                'screen' => new None(),
                'previousHref' => new None(),
                'nextHref' => new None(),
                'rows' => $rows,
                'allScreensHref' => $backHref,
            ]);
        }

        $screen = Option::fromValue($screens[$position - 1] ?? null)
            ->map(fn (ArtifactScreen $found): ShownScreenData => $this->shownScreenOf($artifact, $found));

        $previousHref = Option::when(
            $position > 1,
            fn (): string => $this->screenHref($artifact, $number, $position - 1),
        );

        $nextHref = Option::when(
            $position < $total,
            fn (): string => $this->screenHref($artifact, $number, $position + 1),
        );

        $allScreensHref = Option::when(
            $total > 1,
            fn (): string => $this->overviewHref($artifact, $number, new Some($position)),
        );

        return ArtifactSheetData::from([
            'total' => $total,
            'position' => $position,
            'screen' => $screen,
            'previousHref' => $previousHref,
            'nextHref' => $nextHref,
            'rows' => [],
            'allScreensHref' => $allScreensHref,
        ]);
    }

    /**
     * Every kept version, the newest first, with the one that is read marked.
     *
     * @param  Artifact  $artifact
     * @return list<EditorVersionData>
     */
    public function versionsOf(Artifact $artifact): array
    {
        $versions = $artifact->versions()->orderByDesc('number')->limit(ArtifactLimits::VERSION_LIST_LIMIT)->get();
        $names = $this->makersOf($versions);

        return $versions->map(function (ArtifactVersion $version) use ($artifact, $names): EditorVersionData {
            $href = $this->hrefOfVersion($version, $artifact);

            return EditorVersionData::from([
                'key' => $version->id,
                'name' => $names[$version->actor_id],
                'time' => $version->created_at,
                'href' => $href,
                'isShown' => false,
                'detail' => __('artifacts.page.version', ['version' => $version->number]),
                'change' => $version->change,
            ]);
        })->values()->all();
    }

    /**
     * The open screen: its frame, or the line in its place with what can be done about it.
     */
    public function shownScreenOf(Artifact $artifact, ArtifactScreen $screen): ShownScreenData
    {
        $line = $this->lineFor($screen);
        $frame = Option::when($line->isEmpty(), fn (): ScreenFrameData => $this->frameOf($screen));
        $tryAgain = Option::when($screen->wasGivenUp(), fn (): PageActionData => $this->tryAgainOf($artifact, $screen));

        return ShownScreenData::from([
            'title' => $screen->title,
            'frame' => $frame,
            'line' => $line,
            'tryAgain' => $tryAgain,
        ]);
    }

    /**
     * The address of one screen of the version.
     */
    public function screenHref(Artifact $artifact, int $number, int $screen): string
    {
        return $this->urls->route('artifacts.version', [
            $artifact->id,
            $number,
            'screen' => $screen,
        ]);
    }

    /**
     * The name of whoever made each of the records, by actor id, with a word for one that is gone.
     *
     * @param  Collection<array-key, covariant object>  $records
     * @return array<string, string>
     */
    public function makersOf(Collection $records): array
    {
        return $this->names->namesOfOwnersOrGone($records);
    }

    /**
     * The line that says who made the version.
     */
    private function madeByOf(ArtifactVersion $version): string
    {
        return __('artifacts.page.made_by', [
            'name' => $this->names->nameOrGone($version->actor_id),
            'version' => $version->number,
        ]);
    }

    /**
     * The action that makes an older version the newest again, once the user confirms it; none for the newest.
     *
     * @param  Artifact  $artifact
     * @param  int  $number
     * @return Option<PageActionData>
     */
    private function bringBackOf(Artifact $artifact, int $number): Option
    {
        if ($number < 1 || $number >= $artifact->version) {
            return new None();
        }

        $restore = PageActionData::ofCommand(
            __('artifacts.actions.bring_back'),
            RestoreArtifactVersionCommand::class,
            $artifact->id,
            [
                'version' => $number,
                'basedOn' => $artifact->version,
            ],
        );

        return new Some($restore->withConfirm(__('artifacts.actions.restore_question', ['version' => $number]))
            ->withConfirmLine(__('artifacts.actions.restore_line'))
            ->withConfirmLabel(__('artifacts.actions.restore')));
    }

    /**
     * The action that has a given up screen made again.
     */
    private function tryAgainOf(Artifact $artifact, ArtifactScreen $screen): PageActionData
    {
        return PageActionData::ofCommand(
            __('artifacts.actions.try_again'),
            TryStillScreenAgainCommand::class,
            $artifact->id,
            ['screenId' => $screen->id],
        );
    }

    /**
     * The words that stand in place of the screen; none for one the frame shows, or asks for when it is stale.
     *
     * @param  ArtifactScreen  $screen
     * @return Option<string>
     */
    private function lineFor(ArtifactScreen $screen): Option
    {
        if ($screen->isWaiting()) {
            return new Some(__('artifacts.screen.getting_ready'));
        }

        if ($screen->wasGivenUp()) {
            return new Some(__('artifacts.screen.gave_up', ['count' => ArtifactScreen::TRY_LIMIT]));
        }

        if (! $screen->state->is(ScreenState::NotShown) || $screen->isStale($this->rules->number())) {
            return new None();
        }

        $reason = Option::fromValue($screen->reason->getOrElse(null))
            ->flatMap(static fn (string $value): Option => Option::fromValue(NotShownReason::tryFrom($value)))
            ->map(static fn (NotShownReason $found): string => __("artifacts.not_shown.{$found->value}"))
            ->getOrElse(__('artifacts.not_shown.other'));

        return new Some(__('artifacts.screen.not_shown_because', ['reason' => $reason]));
    }

    /**
     * The frame of the screen; its address changes when the screen is made anew, so the frame is read again.
     */
    private function frameOf(ArtifactScreen $screen): ScreenFrameData
    {
        $address = $this->urls->route(
            'artifacts.screens.show',
            [$screen->id, ...$screen->madeParts()],
            absolute: false,
        );

        return ScreenFrameData::from([
            'address' => $address,
            'title' => $screen->title,
            'width' => $screen->width,
            'height' => Option::when($screen->height > 0, static fn (): int => $screen->height),
        ]);
    }

    /**
     * The rows artifact.json names, each with its screens.
     *
     * @param  Artifact  $artifact
     * @param  ArtifactVersion  $version
     * @param  list<ArtifactScreen>  $screens
     * @return list<ScreenRowData>
     */
    private function rowsOf(Artifact $artifact, ArtifactVersion $version, array $screens): array
    {
        $numbers = [];

        foreach ($screens as $index => $screen) {
            $numbers[$screen->name] = $index + 1;
        }

        $indexRows = ArtifactFile::query()->named($version->id, 'artifact.json')->option()
            ->map(fn (ArtifactFile $file): string => $this->disk->read($file->digest))
            ->map(ArtifactIndexData::rowsOf(...))
            ->getOrElse([]);

        return array_map(function (IndexRow $row) use ($artifact, $version, $screens, $numbers): ScreenRowData {
            $entries = [];

            foreach ($row->screens as $name) {
                if (! array_key_exists($name, $numbers)) {
                    continue;
                }

                $number = $numbers[$name];
                $href = $this->screenHref($artifact, $version->number, $number);

                $entries[] = $this->previewOf($screens[$number - 1], $href);
            }

            return ScreenRowData::from([
                'title' => $row->title,
                'note' => $row->note,
                'screens' => $entries,
            ]);
        }, $indexRows);
    }

    /**
     * The small picture of one screen, or the line in its place.
     */
    private function previewOf(ArtifactScreen $screen, string $href): ArtifactPreviewData
    {
        $line = $this->lineFor($screen);
        $frame = Option::when($line->isEmpty(), fn (): ScreenFrameData => $this->frameOf($screen));

        return new ArtifactPreviewData($screen->title, $frame, $line, $href);
    }

    /**
     * The address of the version's first screen.
     */
    private function versionHref(Artifact $artifact, int $number): string
    {
        return $this->urls->route('artifacts.version', [$artifact->id, $number]);
    }

    /**
     * The address of every screen of the version in its rows, with the screen to go back to when there is one.
     *
     * @param  Artifact  $artifact
     * @param  int  $number
     * @param  Option<int>  $open
     * @return string
     */
    private function overviewHref(Artifact $artifact, int $number, Option $open = new None()): string
    {
        $screen = $open->map(static fn (int $position): array => ['screen' => $position])->getOrElse([]);

        return $this->urls->route('artifacts.version', [
            $artifact->id,
            $number,
            'view' => 'screens',
            ...$screen,
        ]);
    }

    /**
     * Where the version is read.
     */
    private function hrefOfVersion(ArtifactVersion $version, Artifact $artifact): string
    {
        if ($version->number === $artifact->version) {
            return $this->urls->route('artifacts.show', $artifact->id);
        }

        return $this->versionHref($artifact, $version->number);
    }
}
