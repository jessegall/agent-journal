<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\SheetComponentData;
use Domain\Artifacts\Enums\DrawingPart;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Http\Data\SystemCardData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Illuminate\Routing\UrlGenerator;

/**
 * Makes the cards and frames of components, each drawn by the still screen of its preview.
 */
final readonly class SystemCards
{
    private const int CARD_WIDTH = 520;

    private const int CARD_HEIGHT = 292;

    private const int PANE_WIDTH = 560;

    private const int PANE_HEIGHT_LEAST = 200;

    private const int PANE_HEIGHT_MOST = 700;

    public function __construct(private UrlGenerator $urls, private StillRules $rules) {}

    /**
     * The screen of each preview of the newest version, by the name of its component.
     *
     * @param  Artifact  $system
     * @return array<string, ArtifactScreen>
     */
    public function screensOf(Artifact $system): array
    {
        $screens = [];

        foreach ($system->versionNumbered($system->version) as $version) {
            $found = $version->screens();

            foreach ($found as $screen) {
                $screens[$screen->name] = $screen;
            }
        }

        return $screens;
    }

    /**
     * The card of a component.
     *
     * @param  Artifact  $system
     * @param  string  $name
     * @param  SheetComponentData  $component
     * @param  array<string, ArtifactScreen>  $screens
     * @param  Option<string>  $theme  appended to the frame's address; the page adds it itself when left out
     * @return SystemCardData
     */
    public function cardOf(
        Artifact $system,
        string $name,
        SheetComponentData $component,
        array $screens,
        Option $theme = new None(),
    ): SystemCardData {
        $screen = Option::fromValue($screens[$name] ?? null);

        return new SystemCardData(
            $name,
            $this->urls->route('artifacts.component', [$system->id, $name], absolute: false),
            $component->summary,
            $this->frameOf(DrawingPart::Drawing, $screen, $theme),
            $this->lineOf($component->hasPreview, $screen),
        );
    }

    /**
     * The frame of a part of the preview; none while there is none to show.
     *
     * @param  DrawingPart  $part
     * @param  Option<ArtifactScreen>  $screen
     * @param  Option<string>  $theme
     * @return Option<ScreenFrameData>
     */
    public function frameOf(DrawingPart $part, Option $screen = new None(), Option $theme = new None()): Option
    {
        return $screen
            ->filter(static fn (ArtifactScreen $shown): bool => $shown->state->is(ScreenState::Shown))
            ->map(function (ArtifactScreen $shown) use ($part, $theme): ScreenFrameData {
                $query = ['part' => $part->value];

                foreach ($theme as $name) {
                    $query['theme'] = $name;
                }

                $full = $this->urls->route(
                    'artifacts.screens.show',
                    [$shown->id, ...$shown->madeParts(), ...$query],
                    absolute: false,
                );

                return $this->sizedFrame($full, $shown, $part);
            });
    }

    /**
     * Why a card has no drawing; none when it has one.
     *
     * @param  bool  $hasPreview
     * @param  Option<ArtifactScreen>  $screen
     * @return Option<string>
     */
    public function lineOf(bool $hasPreview, Option $screen = new None()): Option
    {
        if (! $hasPreview) {
            return new Some(__('artifacts.system.no_preview'));
        }

        foreach ($screen as $shown) {
            if ($shown->state->is(ScreenState::Shown)) {
                return new None();
            }

            if ($shown->isWaiting()) {
                return new Some(__('artifacts.screen.getting_ready'));
            }
        }

        return new Some(__('artifacts.screen.not_shown'));
    }

    /**
     * The name of a group as it is shown: a component without one stands under Other.
     *
     * @param  Option<string>  $group
     * @return string
     */
    public function groupName(Option $group = new None()): string
    {
        return $group->getOrCall(static fn (): string => __('artifacts.system.other'));
    }

    /**
     * The frame of a screen at the size of the part that draws it.
     */
    private function sizedFrame(string $address, ArtifactScreen $screen, DrawingPart $part): ScreenFrameData
    {
        if ($part === DrawingPart::Drawing) {
            return ScreenFrameData::from([
                'address' => $address,
                'title' => $screen->title,
                'width' => self::CARD_WIDTH,
                'height' => self::CARD_HEIGHT,
                'waitingLine' => $this->waitingLineOf($screen),
            ]);
        }

        $height = min(self::PANE_HEIGHT_MOST, max(self::PANE_HEIGHT_LEAST, intdiv($screen->height, 2)));

        return ScreenFrameData::from([
            'address' => $address,
            'title' => $screen->title,
            'width' => self::PANE_WIDTH,
            'height' => $height,
            'waitingLine' => $this->waitingLineOf($screen),
        ]);
    }

    /**
     * The word for a screen another writer made, which its frame has drawn again; none for any other.
     *
     * @param  ArtifactScreen  $screen
     * @return Option<string>
     */
    private function waitingLineOf(ArtifactScreen $screen): Option
    {
        return Option::when(
            $screen->isStale($this->rules->number()),
            static fn (): string => __('artifacts.screen.getting_ready'),
        );
    }
}
