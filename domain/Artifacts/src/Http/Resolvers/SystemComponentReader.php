<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\Option;
use Domain\Artifacts\Data\SystemSheetData;
use Domain\Artifacts\Enums\DrawingPart;
use Domain\Artifacts\Http\Data\SystemComponentData;
use Domain\Artifacts\Http\Data\SystemSiblingData;
use Domain\Artifacts\Http\Data\SystemThemeFrameData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\SystemCards;
use Domain\Artifacts\Support\SystemCatalog;
use Domain\Artifacts\System\SystemToken;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Reads one component of a design system: its drawing in each theme, the others of its group and its README.
 */
final readonly class SystemComponentReader
{
    public function __construct(
        private SystemCatalog $catalog,
        private SystemCards $cards,
        private UrlGenerator $urls,
    ) {}

    /**
     * Whether the newest version has a component of the name.
     */
    public function has(Artifact $system, string $name): bool
    {
        return isset($this->catalog->of($system, $system->version)->components[$name]);
    }

    /**
     * A component of the newest version, which `has` answers to.
     */
    public function componentOf(Artifact $system, string $name): SystemComponentData
    {
        $sheet = $this->catalog->of($system, $system->version);
        $components = $sheet->components;
        $component = $components[$name];
        $group = $this->cards->groupName($component->group);
        $siblings = [];

        foreach ($components as $other => $facts) {
            if ($this->cards->groupName($facts->group) !== $group) {
                continue;
            }

            $href = $this->urls->route('artifacts.component', [$system->id, (string) $other], absolute: false);

            $siblings[] = SystemSiblingData::from([
                'name' => (string) $other,
                'href' => $href,
                'isOpen' => (string) $other === $name,
            ]);
        }

        return SystemComponentData::from([
            'name' => $name,
            'summary' => $component->summary,
            'group' => $group,
            'groupCount' => count($siblings),
            'allHref' => $this->urls->route('artifacts.components', $system->id, absolute: false),
            'total' => count($components),
            'siblings' => $siblings,
            'frames' => $this->framesOf($system, $sheet, $name),
            'sections' => $this->catalog->sectionsOf($system, $system->version, $name),
        ]);
    }

    /**
     * One frame for each of the first two themes, or one when the system names none.
     *
     * @param  Artifact  $system
     * @param  SystemSheetData  $sheet
     * @param  string  $name
     * @return list<SystemThemeFrameData>
     */
    private function framesOf(Artifact $system, SystemSheetData $sheet, string $name): array
    {
        $screen = Option::fromValue($this->cards->screensOf($system)[$name] ?? null);
        $frames = [];

        $hasPreview = $sheet->components[$name]->hasPreview;
        $everyTheme = $sheet->themes === [] ? [SystemToken::EVERY_THEME] : $sheet->themes;

        foreach (array_slice($everyTheme, 0, 2) as $theme) {
            $asked = Option::when($theme !== SystemToken::EVERY_THEME, static fn (): string => $theme);

            $frames[] = SystemThemeFrameData::from([
                'id' => $theme,
                'label' => Str::headline($theme),
                'frame' => $this->cards->frameOf(DrawingPart::Pane, $screen, $asked),
                'line' => $this->cards->lineOf($hasPreview, $screen),
            ]);
        }

        return $frames;
    }
}
