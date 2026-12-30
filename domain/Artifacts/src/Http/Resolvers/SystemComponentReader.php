<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\Option;
use Domain\Artifacts\Enums\DrawingPart;
use Domain\Artifacts\Http\Data\SystemComponentData;
use Domain\Artifacts\Http\Data\SystemSiblingData;
use Domain\Artifacts\Http\Data\SystemTextData;
use Domain\Artifacts\Http\Data\SystemThemeFrameData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\SystemCards;
use Domain\Artifacts\Support\SystemCatalog;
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
        return isset($this->catalog->of($system, $system->version)['components'][$name]);
    }

    /**
     * A component of the newest version, which `has` answers to.
     */
    public function componentOf(Artifact $system, string $name): SystemComponentData
    {
        $sheet = $this->catalog->of($system, $system->version);
        $components = $sheet['components'];
        $component = $components[$name];
        $group = $this->cards->groupName($component['group']);
        $siblings = [];

        foreach ($components as $other => $facts) {
            if ($this->cards->groupName($facts['group']) === $group) {
                $href = $this->urls->route('artifacts.component', [$system->id, (string) $other], absolute: false);

                $siblings[] = new SystemSiblingData((string) $other, $href, (string) $other === $name);
            }
        }

        return new SystemComponentData(
            $name,
            Option::fromValue($component['summary'][0] ?? null),
            $group,
            count($siblings),
            $this->urls->route('artifacts.components', $system->id, absolute: false),
            count($components),
            $siblings,
            $this->framesOf($system, $sheet['themes'], $name, $component['hasPreview']),
            array_map(
                static fn (array $section): SystemTextData => new SystemTextData(
                    $section['title'],
                    $section['html'],
                    $section['rows'],
                ),
                $this->catalog->sectionsOf($system, $system->version, $name),
            ),
        );
    }

    /**
     * One frame for each of the first two themes, or one when the system names none.
     *
     * @param  Artifact  $system
     * @param  list<string>  $themes
     * @param  string  $name
     * @param  bool  $hasPreview
     * @return list<SystemThemeFrameData>
     */
    private function framesOf(Artifact $system, array $themes, string $name, bool $hasPreview): array
    {
        $screen = Option::fromValue($this->cards->screensOf($system)[$name] ?? null);
        $frames = [];

        foreach (array_slice($themes === [] ? [''] : $themes, 0, 2) as $theme) {
            $asked = Option::when($theme !== '', static fn (): string => $theme);

            $frames[] = new SystemThemeFrameData(
                $theme,
                Str::headline($theme),
                $this->cards->frameOf(DrawingPart::Pane, $screen, $asked),
                $this->cards->lineOf($hasPreview, $screen),
            );
        }

        return $frames;
    }
}
