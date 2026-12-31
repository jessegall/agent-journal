<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Contracts\ArtifactProjectSource;
use Domain\Artifacts\Data\SheetColourData;
use Domain\Artifacts\Data\SheetComponentData;
use Domain\Artifacts\Data\SheetShadowData;
use Domain\Artifacts\Data\SystemSheetData;
use Domain\Artifacts\Dto\SystemStanding;
use Domain\Artifacts\Http\Data\SystemColourData;
use Domain\Artifacts\Http\Data\SystemColourGroupData;
use Domain\Artifacts\Http\Data\SystemFactData;
use Domain\Artifacts\Http\Data\SystemFontData;
use Domain\Artifacts\Http\Data\SystemHeadData;
use Domain\Artifacts\Http\Data\SystemLookData;
use Domain\Artifacts\Http\Data\SystemMeasureData;
use Domain\Artifacts\Http\Data\SystemOverviewData;
use Domain\Artifacts\Http\Data\SystemShapeData;
use Domain\Artifacts\Http\Data\SystemStylesData;
use Domain\Artifacts\Http\Data\SystemTabData;
use Domain\Artifacts\Http\Data\SystemThemeData;
use Domain\Artifacts\Http\Data\SystemTileData;
use Domain\Artifacts\Http\Data\SystemTypeData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\SystemCards;
use Domain\Artifacts\Support\SystemCatalog;
use Domain\Artifacts\Support\SystemStandings;
use Domain\Artifacts\System\SystemColourReading;
use Domain\Artifacts\System\SystemToken;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Reads the tabs of a design system, how it looks and its colours, type and shape.
 */
final readonly class SystemReader
{
    private const int DRAWINGS_LIMIT = 4;

    private const int STRIP_LIMIT = 12;

    private const int TILES_LIMIT = 8;

    private const int STEPS_SHOWN = 5;

    public function __construct(
        private SystemCatalog $catalog,
        private SystemCards $cards,
        private SystemStandings $standings,
        private SystemColourReading $colourReading,
        private UrlGenerator $urls,
        private Journal $journal,
    ) {}

    /**
     * The tabs the system has, with a mark on the rules while the person has something to decide.
     *
     * @param  Artifact  $system
     * @param  Actor  $person
     * @param  string  $open  the key of the open tab
     * @return SystemHeadData
     */
    public function headOf(Artifact $system, Actor $person, string $open): SystemHeadData
    {
        $sheet = $this->catalog->of($system, $system->version);

        $hasStyles = $sheet->colours !== [] || $sheet->families !== [] || $sheet->styles !== []
            || $sheet->radius !== [] || $sheet->shadows !== [];

        $tabs = [$this->tabOf($system, 'overview', 'artifacts.show', $open)];

        if ($hasStyles) {
            $tabs[] = $this->tabOf($system, 'styles', 'artifacts.styles', $open);
        }

        if ($sheet->components !== []) {
            $tabs[] = $this->tabOf($system, 'components', 'artifacts.components', $open);
        }

        if ($sheet->rulesTaken) {
            $asks = $this->standings->of($system, $person)->asks();

            $tabs[] = $this->tabOf($system, 'rules', 'artifacts.rules', $open, $asks);
        }

        return SystemHeadData::from([
            'tabs' => $tabs,
            'versionLine' => __('artifacts.system.version_line', [
                'version' => $system->version,
                'when' => $system->updated_at?->diffForHumans() ?? '',
            ]),
        ]);
    }

    /**
     * How the newest version looks, and where it is used.
     */
    public function overviewOf(Artifact $system, Actor $person): SystemOverviewData
    {
        $sheet = $this->catalog->of($system, $system->version);
        $standing = $this->standings->of($system, $person);
        $looks = $this->looksOf($system, $sheet);
        $hasComponents = $sheet->components !== [];

        return SystemOverviewData::from([
            'name' => $system->title,
            'tagline' => $sheet->tagline,
            'looks' => $looks,
            'tiles' => $this->tilesWithoutComponents($hasComponents, $sheet),
            'samples' => $this->samplesWithoutComponents($hasComponents, $sheet),
            'type' => $this->typeOf($sheet, self::STEPS_SHOWN),
            'shape' => $this->shapeOf($sheet),
            'uses' => $this->usesOf($system, $standing),
            'contents' => $this->contentsWithoutComponents($hasComponents, $sheet),
        ]);
    }

    /**
     * The colours, type and shape of the newest version.
     */
    public function stylesOf(Artifact $system): SystemStylesData
    {
        $sheet = $this->catalog->of($system, $system->version);

        return SystemStylesData::from([
            'themes' => $this->themesOf($sheet),
            'groups' => $this->colourGroupsOf($sheet),
            'type' => $this->typeOf($sheet, PHP_INT_MAX),
            'shape' => $this->shapeOf($sheet),
        ]);
    }

    /**
     * Each theme of the files with the name it is shown by and the colours it stands on.
     *
     * @param  SystemSheetData  $sheet
     * @return list<SystemThemeData>
     */
    public function themesOf(SystemSheetData $sheet): array
    {
        return array_map(function (string $theme) use ($sheet): SystemThemeData {
            $colours = $this->valuesIn($sheet, $theme);

            return SystemThemeData::from([
                'id' => $theme,
                'label' => Str::headline($theme),
                'ground' => $this->colourReading->groundOf($colours, $theme),
                'ink' => $this->colourReading->inkOf($colours, $theme),
            ]);
        }, $sheet->themes);
    }

    /**
     * @param  Artifact  $system
     * @param  string  $key
     * @param  string  $route
     * @param  string  $open
     * @param  bool  $asks
     * @return SystemTabData
     */
    private function tabOf(Artifact $system, string $key, string $route, string $open, bool $asks = false): SystemTabData
    {
        return SystemTabData::from([
            'key' => $key,
            'label' => __("artifacts.system.tabs.{$key}"),
            'href' => $this->urls->route($route, $system->id, absolute: false),
            'isOpen' => $key === $open,
            'asks' => $asks,
        ]);
    }

    /**
     * @param  Artifact  $system
     * @param  SystemSheetData  $sheet
     * @return list<SystemLookData>
     */
    private function looksOf(Artifact $system, SystemSheetData $sheet): array
    {
        $everyTheme = $sheet->themes === [] ? [SystemToken::EVERY_THEME] : $sheet->themes;
        $themes = array_slice($everyTheme, 0, 2);
        $screens = $this->screensOfComponents($sheet, $system);
        $drawn = $this->drawnNames($sheet->components, $screens);
        $looks = [];

        foreach ($themes as $theme) {
            $colours = $this->valuesIn($sheet, $theme);
            $drawings = [];

            foreach ($drawn as $name) {
                $asked = Option::when($theme !== SystemToken::EVERY_THEME, static fn (): string => $theme);

                $drawings[] = $this->cards->cardOf($system, $name, $sheet->components[$name], $screens, $asked);
            }

            $looks[] = SystemLookData::from([
                'id' => $theme,
                'ground' => $this->colourReading->groundOf($colours, $theme),
                'ink' => $this->colourReading->inkOf($colours, $theme),
                'drawings' => $drawings,
                'strip' => array_slice(array_values($colours), 0, self::STRIP_LIMIT),
            ]);
        }

        return $looks;
    }

    /**
     * A few components with a drawing, from different groups, the largest drawings first.
     *
     * @param  array<string, SheetComponentData>  $components
     * @param  array<string, ArtifactScreen>  $screens
     * @return list<string>
     */
    private function drawnNames(array $components, array $screens): array
    {
        $largest = [];

        foreach ($components as $name => $component) {
            if (! $component->hasPreview) {
                continue;
            }

            $height = isset($screens[$name]) ? $screens[$name]->height : 0;
            $group = $this->cards->groupName($component->group);

            if (! isset($largest[$group]) || $height > $largest[$group][1]) {
                $largest[$group] = [(string) $name, $height];
            }
        }

        usort($largest, static fn (array $first, array $second): int => $second[1] <=> $first[1]);

        return array_column(array_slice($largest, 0, self::DRAWINGS_LIMIT), 0);
    }

    /**
     * @param  SystemSheetData  $sheet
     * @param  string  $theme
     * @return array<string, string>
     */
    private function valuesIn(SystemSheetData $sheet, string $theme): array
    {
        $values = [];

        foreach ($sheet->colours as $colour) {
            foreach (Option::fromArraysValue($colour->values, $theme) as $value) {
                $values[$colour->name] = $value;
            }
        }

        return $values;
    }

    /**
     * The first colours as blocks, each with words that read on it.
     *
     * @param  SystemSheetData  $sheet
     * @return list<SystemTileData>
     */
    private function tilesOf(SystemSheetData $sheet): array
    {
        $colours = $this->valuesIn($sheet, $sheet->themes[0] ?? SystemToken::EVERY_THEME);
        $tiles = [];

        foreach (array_slice($colours, 0, self::TILES_LIMIT, true) as $name => $value) {
            $tiles[] = SystemTileData::from([
                'name' => (string) $name,
                'ground' => $value,
                'ink' => $this->colourReading->readableOn($value),
            ]);
        }

        return $tiles;
    }

    /**
     * Pairs of colours that are read together: ink on ground, ground on ink.
     *
     * @param  SystemSheetData  $sheet
     * @return list<SystemTileData>
     */
    private function samplesOf(SystemSheetData $sheet): array
    {
        if ($sheet->colours === []) {
            return [];
        }

        $theme = $sheet->themes[0] ?? SystemToken::EVERY_THEME;
        $colours = $this->valuesIn($sheet, $theme);
        $ground = $this->colourReading->groundOf($colours, $theme);
        $ink = $this->colourReading->inkOf($colours, $theme);
        $groundName = $this->nameOf($colours, $ground);
        $inkName = $this->nameOf($colours, $ink);

        return [
            SystemTileData::from([
                'name' => $this->onWords($inkName, $groundName),
                'ground' => $ground,
                'ink' => $ink,
            ]),
            SystemTileData::from([
                'name' => $this->onWords($groundName, $inkName),
                'ground' => $ink,
                'ink' => $ground,
            ]),
        ];
    }

    /**
     * @param  string  $ink
     * @param  string  $ground
     * @return string
     */
    private function onWords(string $ink, string $ground): string
    {
        return __('artifacts.system.on', [
            'ink' => $ink,
            'ground' => $ground,
        ]);
    }

    /**
     * The name of the colour with this value, or the value itself.
     *
     * @param  array<string, string>  $colours
     * @param  string  $value
     * @return string
     */
    private function nameOf(array $colours, string $value): string
    {
        $name = array_search($value, $colours, true);

        if ($name === false) {
            return $value;
        }

        return (string) $name;
    }

    /**
     * What a system without components holds.
     *
     * @param  SystemSheetData  $sheet
     * @return list<SystemFactData>
     */
    private function contentsOf(SystemSheetData $sheet): array
    {
        $none = __('artifacts.system.none');

        $rules = $this->shownRules($sheet, $none);

        $hasNoType = $sheet->families === [] && $sheet->styles === [];
        $type = $this->shownType($hasNoType, $none, $sheet);

        return [
            SystemFactData::from([
                'label' => __('artifacts.system.colours'),
                'value' => $this->shownColours($sheet, $none),
                'isGood' => $sheet->colours !== [],
            ]),
            SystemFactData::from([
                'label' => __('artifacts.system.rules'),
                'value' => $rules,
                'isGood' => $sheet->rulesLines > 0,
            ]),
            SystemFactData::from([
                'label' => __('artifacts.system.type'),
                'value' => $type,
                'isGood' => $sheet->families !== [],
            ]),
            SystemFactData::from([
                'label' => __('artifacts.system.components'),
                'value' => $none,
                'isGood' => false,
            ]),
        ];
    }

    /**
     * Where the system is chosen, with the projects the person manages by their names.
     *
     * @param  Artifact  $system
     * @param  SystemStanding  $standing
     * @return list<SystemFactData>
     */
    private function usesOf(Artifact $system, SystemStanding $standing): array
    {
        if ($standing->choices === []) {
            return [SystemFactData::from([
                'label' => __('artifacts.system.not_chosen'),
                'value' => new None(),
                'isGood' => false,
            ])];
        }

        $names = [];

        foreach ($this->journal->extensions()->implementing(ArtifactProjectSource::class)->make() as $source) {
            $names = $source->names();
        }

        $mine = array_column($standing->mine, 'id');
        $uses = [];
        $others = 0;

        foreach ($standing->choices as $choice) {
            $version = $this->givenAt($choice);
            $key = $choice->projectKey();

            if ($key->isEmpty()) {
                $uses[] = SystemFactData::from([
                    'label' => __('artifacts.system.of_journal'),
                    'value' => $version,
                    'isGood' => false,
                ]);

                continue;
            }

            if (! in_array($choice->id, $mine, true)) {
                $others++;

                continue;
            }

            $uses[] = SystemFactData::from([
                'label' => $names[$key->get()] ?? $key->get(),
                'value' => $version,
                'isGood' => false,
            ]);
        }

        if ($others > 0) {
            $label = trans_choice('artifacts.system.used_by', $others, ['count' => $others]);

            $uses[] = SystemFactData::from([
                'label' => $label,
                'value' => new None(),
                'isGood' => false,
            ]);
        }

        if ($this->catalog->of($system, $system->version)->rulesTaken) {
            $uses[] = $this->rulesFactOf($standing);
        }

        return $uses;
    }

    /**
     * The version chosen there, and that agents get nothing of it while its rules wait for their yes.
     */
    private function givenAt(ArtifactSystemChoice $choice): string
    {
        $version = __('artifacts.page.version', ['version' => $choice->version]);

        if ($choice->hasApprovedRules()) {
            return $version;
        }

        return $version.' · '.__('artifacts.system.needs_approval');
    }

    /**
     * @param  SystemStanding  $standing
     * @return SystemFactData
     */
    private function rulesFactOf(SystemStanding $standing): SystemFactData
    {
        $label = __('artifacts.system.rules');
        $approved = array_all($standing->shown(), static fn ($choice): bool => $choice->hasApprovedRules());

        if ($standing->versionBehind() > 0) {
            return SystemFactData::from([
                'label' => $label,
                'value' => __('artifacts.system.waits', ['version' => $standing->version]),
                'isGood' => false,
            ]);
        }

        if (! $approved) {
            return SystemFactData::from([
                'label' => $label,
                'value' => __('artifacts.system.needs_approval'),
                'isGood' => false,
            ]);
        }

        return SystemFactData::from([
            'label' => $label,
            'value' => __('artifacts.system.follows'),
            'isGood' => true,
        ]);
    }

    /**
     * The fonts and sizes of text; none when the files name neither.
     *
     * @param  SystemSheetData  $sheet
     * @param  int  $limit  the most sizes, the first ones
     * @return Option<SystemTypeData>
     */
    private function typeOf(SystemSheetData $sheet, int $limit): Option
    {
        if ($sheet->families === [] && $sheet->styles === []) {
            return new None();
        }

        $fonts = [];

        foreach ($sheet->families as $name => $stack) {
            $first = trim((string) explode(',', $stack)[0], " \"'");

            $fonts[] = SystemFontData::from([
                'name' => (string) $name,
                'family' => $first,
                'stack' => $stack,
                'hasFile' => $sheet->hasFontFile,
            ]);
        }

        $steps = array_slice($sheet->styles, 0, $limit);

        $weights = array_values(array_unique(array_column($sheet->styles, 'weight')));

        sort($weights);

        return new Some(SystemTypeData::from([
            'fonts' => $fonts,
            'weights' => $weights,
            'steps' => $steps,
        ]));
    }

    /**
     * @param  SystemSheetData  $sheet
     * @return Option<SystemShapeData>
     */
    private function shapeOf(SystemSheetData $sheet): Option
    {
        if ($sheet->radius === [] && $sheet->spacing === [] && $sheet->shadows === []) {
            return new None();
        }

        $theme = $sheet->themes[0] ?? SystemToken::EVERY_THEME;

        $shadows = array_map(
            static fn (SheetShadowData $shadow): SystemMeasureData => SystemMeasureData::from([
                'name' => $shadow->name,
                'value' => Option::fromArraysValue($shadow->values, $theme),
            ]),
            $sheet->shadows,
        );

        return new Some(SystemShapeData::from([
            'corners' => $sheet->radius,
            'spaces' => $sheet->spacing,
            'shadows' => $shadows,
            'sizes' => $sheet->sizes,
        ]));
    }

    /**
     * @param  SystemSheetData  $sheet
     * @return list<SystemColourGroupData>
     */
    private function colourGroupsOf(SystemSheetData $sheet): array
    {
        $byName = array_column($sheet->colours, null, 'name');
        $themes = $sheet->themes === [] ? [SystemToken::EVERY_THEME] : $sheet->themes;
        $groups = [];

        foreach ($this->colourReading->grouped(array_keys($byName)) as $start => $names) {
            $colours = array_map($this->colourOf(?, $byName, $themes), $names);

            $title = $this->titleOfGroup($start);

            $groups[] = SystemColourGroupData::from([
                'name' => $title,
                'colours' => $colours,
            ]);
        }

        return $groups;
    }

    /**
     * The tiles, for a system without components.
     *
     * @param  bool  $hasComponents
     * @param  SystemSheetData  $sheet
     * @return list<SystemTileData>
     */
    private function tilesWithoutComponents(bool $hasComponents, SystemSheetData $sheet): array
    {
        if ($hasComponents) {
            return [];
        }

        return $this->tilesOf($sheet);
    }

    /**
     * The samples, for a system without components.
     *
     * @param  bool  $hasComponents
     * @param  SystemSheetData  $sheet
     * @return list<SystemTileData>
     */
    private function samplesWithoutComponents(bool $hasComponents, SystemSheetData $sheet): array
    {
        if ($hasComponents) {
            return [];
        }

        return $this->samplesOf($sheet);
    }

    /**
     * The contents, for a system without components.
     *
     * @param  bool  $hasComponents
     * @param  SystemSheetData  $sheet
     * @return list<SystemFactData>
     */
    private function contentsWithoutComponents(bool $hasComponents, SystemSheetData $sheet): array
    {
        if ($hasComponents) {
            return [];
        }

        return $this->contentsOf($sheet);
    }

    /**
     * The screens of a system with components.
     *
     * @param  SystemSheetData  $sheet
     * @param  Artifact  $system
     * @return array<string, ArtifactScreen>
     */
    private function screensOfComponents(SystemSheetData $sheet, Artifact $system): array
    {
        if ($sheet->components === []) {
            return [];
        }

        return $this->cards->screensOf($system);
    }

    /**
     * How many lines the rules have, in words.
     *
     * @param  SystemSheetData  $sheet
     * @param  string  $none
     * @return string
     */
    private function shownRules(SystemSheetData $sheet, string $none): string
    {
        if ($sheet->rulesLines <= 0) {
            return $none;
        }

        return trans_choice('artifacts.system.lines', $sheet->rulesLines, ['count' => $sheet->rulesLines]);
    }

    /**
     * How many type families there are.
     *
     * @param  bool  $hasNoType
     * @param  string  $none
     * @param  SystemSheetData  $sheet
     * @return string
     */
    private function shownType(bool $hasNoType, string $none, SystemSheetData $sheet): string
    {
        if ($hasNoType) {
            return $none;
        }

        return (string) count($sheet->families);
    }

    /**
     * How many colours there are.
     *
     * @param  SystemSheetData  $sheet
     * @param  string  $none
     * @return string
     */
    private function shownColours(SystemSheetData $sheet, string $none): string
    {
        if ($sheet->colours === []) {
            return $none;
        }

        return (string) count($sheet->colours);
    }

    /**
     * The title of the group.
     */
    private function titleOfGroup(string $start): string
    {
        if ($start === SystemColourReading::REST) {
            return __('artifacts.system.other');
        }

        return Str::ucfirst($start);
    }

    /**
     * The colour of the name with its value in each theme.
     *
     * @param  string  $name
     * @param  array<string, SheetColourData>  $byName
     * @param  list<string>  $themes
     * @return SystemColourData
     */
    private function colourOf(string $name, array $byName, array $themes): SystemColourData
    {
        $colour = $byName[$name];

        return SystemColourData::from([
            'name' => $name,
            'look' => $this->colourReading->lookOf($name),
            'usage' => $colour->usage,
            'values' => array_map(self::valueIn(?, $colour), $themes),
        ]);
    }

    /**
     * The value of the colour in the theme, when it has one.
     *
     * @param  string  $theme
     * @param  SheetColourData  $colour
     * @return Option<string>
     */
    private static function valueIn(string $theme, SheetColourData $colour): Option
    {
        return Option::fromArraysValue($colour->values, $theme);
    }
}
