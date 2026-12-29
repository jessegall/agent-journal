<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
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
use Domain\Artifacts\Contracts\ArtifactCommentsPlace;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Http\Data\ArtifactHeadData;
use Domain\Artifacts\Http\Data\ArtifactLineData;
use Domain\Artifacts\Http\Data\ArtifactSheetData;
use Domain\Artifacts\Http\Data\ScreenEntryData;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Http\Data\ScreenRowData;
use Domain\Artifacts\Http\Data\ShownScreenData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\StillRules;
use Illuminate\Routing\UrlGenerator;

/**
 * Reads what the pages of an artifact show of one of its versions.
 */
final readonly class ArtifactReader
{
    /**
     * How many characters of a file's digest stand in the address of its frame.
     */
    private const int MADE_LENGTH = 12;

    public function __construct(
        private ActorResolver $actors,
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

        return new ArtifactHeadData(
            $artifact->title,
            RecordMenu::referenceOf($artifact),
            $artifact->version,
            $this->urls->route('artifacts.show', $artifact->id),
            $this->urls->route('artifacts.versions', $artifact->id),
            $share->named(__('core.receivers.share.pill')),
            $this->commentsAddressOf($artifact),
            $artifact->type->is(ArtifactType::System),
        );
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
     * @param  Artifact  $artifact
     * @param  int  $number
     * @param  Option<int>  $openScreen  the number of the screen that is open; none when none is
     * @return ArtifactLineData
     */
    public function lineOf(Artifact $artifact, int $number, Option $openScreen = new None()): ArtifactLineData
    {
        $version = $artifact->versionNumbered($number);
        $screens = $version->map($this->screensOf(...))->getOrElse([]);
        $artifacts = BreadcrumbData::to(__('artifacts.domain.title'), $this->urls->route('artifacts.index'));
        $open = $openScreen->flatMap(static fn (int $at): Option => Option::fromValue($screens[$at - 1] ?? null));
        $isInside = $open->isDefined() && count($screens) > 1;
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

        return new ArtifactLineData(
            $shownVersion,
            $version->map($this->madeByOf(...)),
            $steps,
            $here,
            $screensHref,
            $sourceHref,
            $this->bringBackOf($artifact, $number),
        );
    }

    /**
     * The open screen of the version, or every one in its rows.
     *
     * @param  Artifact  $artifact
     * @param  int  $number
     * @param  int  $screenNumber
     * @param  bool  $isOverview
     * @return ArtifactSheetData
     */
    public function sheetOf(Artifact $artifact, int $number, int $screenNumber, bool $isOverview): ArtifactSheetData
    {
        $version = $artifact->versionNumbered($number);
        $screens = $version->map($this->screensOf(...))->getOrElse([]);
        $total = count($screens);

        if ($isOverview) {
            $rows = $version->map(fn (ArtifactVersion $found): array => $this->rowsOf($artifact, $found, $screens))
                ->getOrElse([]);

            return new ArtifactSheetData(
                $total,
                0,
                new None(),
                new None(),
                new None(),
                $rows,
            );
        }

        $position = min($screenNumber, max(1, $total));
        $screen = Option::fromValue($screens[$position - 1] ?? null)->map($this->shownScreenOf(...));

        $previousHref = Option::when(
            $position > 1,
            fn (): string => $this->screenHref($artifact, $number, $position - 1),
        );

        $nextHref = Option::when(
            $position < $total,
            fn (): string => $this->screenHref($artifact, $number, $position + 1),
        );

        return new ArtifactSheetData(
            $total,
            $position,
            $screen,
            $previousHref,
            $nextHref,
            [],
        );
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
        $names = [];

        return $versions->map(function (ArtifactVersion $version) use ($artifact, &$names): EditorVersionData {
            $names[$version->actor_id] ??= $this->nameOf($version->actor_id);

            $href = $version->number === $artifact->version
                ? $this->urls->route('artifacts.show', $artifact->id)
                : $this->versionHref($artifact, $version->number);

            return new EditorVersionData(
                $version->id,
                $names[$version->actor_id],
                $version->created_at,
                $href,
                false,
                new Some(__('artifacts.page.version', ['version' => $version->number])),
                new Some($version->change),
            );
        })->values()->all();
    }

    /**
     * The name the actor goes by, or that it is gone.
     */
    public function nameOf(string $actorId): string
    {
        return $this->actors->findActor($actorId)
            ->map(static fn (Actor $actor): string => $actor->name())
            ->getOrElse(__('artifacts.page.gone'));
    }

    /**
     * The line that says who made the version.
     */
    private function madeByOf(ArtifactVersion $version): string
    {
        return __('artifacts.page.made_by', [
            'name' => $this->nameOf($version->actor_id),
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
     * The screens of the version in their order.
     *
     * @param  ArtifactVersion  $version
     * @return list<ArtifactScreen>
     */
    private function screensOf(ArtifactVersion $version): array
    {
        return ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get()
            ->values()->all();
    }

    /**
     * The open screen: its frame, or the line in its place.
     */
    private function shownScreenOf(ArtifactScreen $screen): ShownScreenData
    {
        $line = $this->lineFor($screen);
        $frame = Option::when($line->isEmpty(), fn (): ScreenFrameData => $this->frameOf($screen));

        return new ShownScreenData($screen->title, $frame, $line);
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
        $address = $this->urls->route('artifacts.screens.show', $screen->id, absolute: false);

        foreach ($screen->file_digest as $digest) {
            $address .= '?made='.substr($digest, 0, self::MADE_LENGTH);
        }

        return new ScreenFrameData(
            $address,
            $screen->title,
            $screen->width,
            Option::when($screen->height > 0, static fn (): int => $screen->height),
        );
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

        return array_map(function (array $row) use ($artifact, $version, $screens, $numbers): ScreenRowData {
            $entries = [];

            foreach ($row['screens'] as $name) {
                if (array_key_exists($name, $numbers)) {
                    $number = $numbers[$name];
                    $screen = $screens[$number - 1];

                    $entries[] = new ScreenEntryData(
                        $screen->title,
                        $this->sizeOf($screen),
                        $this->screenHref($artifact, $version->number, $number),
                        $this->lineFor($screen),
                    );
                }
            }

            return new ScreenRowData($row['title'], $row['note'], $entries);
        }, $indexRows);
    }

    /**
     * The size of the screen as it reads.
     */
    private function sizeOf(ArtifactScreen $screen): string
    {
        if ($screen->height === 0) {
            return __('artifacts.page.wide', ['width' => $screen->width]);
        }

        return "{$screen->width} × {$screen->height}";
    }

    /**
     * The address of the version's first screen.
     */
    private function versionHref(Artifact $artifact, int $number): string
    {
        return $this->urls->route('artifacts.version', [$artifact->id, $number]);
    }

    /**
     * The address of every screen of the version in its rows.
     */
    private function overviewHref(Artifact $artifact, int $number): string
    {
        return $this->urls->route('artifacts.version', [
            $artifact->id,
            $number,
            'view' => 'screens',
        ]);
    }

    /**
     * The address of one screen of the version.
     */
    private function screenHref(Artifact $artifact, int $number, int $screen): string
    {
        return $this->urls->route('artifacts.version', [
            $artifact->id,
            $number,
            'screen' => $screen,
        ]);
    }
}
