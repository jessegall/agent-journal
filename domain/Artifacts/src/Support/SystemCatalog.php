<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use App\Http\Support\SafeMarkdown;
use Domain\Artifacts\Data\SheetColourData;
use Domain\Artifacts\Data\SheetComponentData;
use Domain\Artifacts\Data\SheetShadowData;
use Domain\Artifacts\Data\SystemSheetData;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Http\Data\SystemMeasureData;
use Domain\Artifacts\Http\Data\SystemStepData;
use Domain\Artifacts\Http\Data\SystemTextData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\System\ReadmeSection;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemContent;
use Domain\Artifacts\System\SystemReadme;
use Domain\Artifacts\System\SystemTextStyle;
use Domain\Artifacts\System\SystemToken;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Collection;

/**
 * What the page of a design system shows of one version: its colours, type, shape, components and rules. A version never
 * changes, so each is read from its files once and kept.
 */
final readonly class SystemCatalog
{
    private const string CACHE_KEY = 'artifacts.system-catalog.3.';

    private const string COMPONENT_KEY = 'artifacts.system-component.1.';

    /**
     * Folders under components that hold the cover and the overview of a system, not a component.
     */
    private const array NOT_COMPONENTS = ['cover', 'components'];

    private const string GROUP = '/\A\s*<!--\s*@dsCard\b[^>]*?\bgroup="([^"]{1,120})"/';

    private const string SIBLING_LINK = '/\A(?:\.\.\/|components\/)([A-Za-z0-9_-]{1,64})\/(?:README\.md|preview\.html)(?:#.*)?\z/';

    public function __construct(
        private ArtifactDisk $disk,
        private SystemContent $content,
        private SystemReadme $readme,
        private RulesText $rules,
        private Repository $cache,
        private UrlGenerator $urls,
    ) {}

    /**
     * What the version holds; empty lists for what it lacks.
     */
    public function of(Artifact $system, int $version): SystemSheetData
    {
        $found = $system->versionNumbered($version);
        $versionId = $found->map(static fn (ArtifactVersion $kept): string => $kept->id)->getOrElse('none');

        $sheet = $this->cache->rememberForever(
            self::CACHE_KEY.$versionId,
            fn (): array => $this->read($system, $found)->toArray(),
        );

        return SystemSheetData::from($sheet);
    }

    /**
     * The README of one component of the version, its sections made into safe HTML.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @param  string  $name  of a component the version has
     * @return list<SystemTextData>
     */
    public function sectionsOf(Artifact $system, int $version, string $name): array
    {
        $found = $system->versionNumbered($version);
        $versionId = $found->map(static fn (ArtifactVersion $kept): string => $kept->id)->getOrElse('none');

        $sections = $this->cache->rememberForever(
            self::COMPONENT_KEY.$versionId.'.'.$name,
            fn (): array => array_map(
                static fn (SystemTextData $section): array => $section->toArray(),
                $this->readSections($system, "components/{$name}/README.md", $found),
            ),
        );

        return array_map(SystemTextData::from(...), $sections);
    }

    /**
     * @param  Artifact  $system
     * @param  string  $path
     * @param  Option<ArtifactVersion>  $found
     * @return list<SystemTextData>
     */
    private function readSections(Artifact $system, string $path, Option $found = new None()): array
    {
        $files = $this->filesOf($found);
        $text = $this->textOf($files, $path);

        return array_map(
            fn (ReadmeSection $section): SystemTextData => new SystemTextData(
                $section->title,
                $this->htmlOf($system, $section->text()),
                $section->rows,
            ),
            $text->map($this->readme->sectionsOf(...))->getOrElse([]),
        );
    }

    /**
     * The Markdown as safe HTML, its links to other components led to their pages.
     */
    private function htmlOf(Artifact $system, string $markdown): string
    {
        $document = SafeMarkdown::documentOf($markdown, function (string $address) use ($system): string {
            if (preg_match(self::SIBLING_LINK, $address, $found) !== 1) {
                return $address;
            }

            return $this->urls->route('artifacts.component', [$system->id, $found[1]], absolute: false);
        });

        return SafeMarkdown::htmlOfNodes($document->children());
    }

    /**
     * @param  Artifact  $system
     * @param  Option<ArtifactVersion>  $found
     * @return SystemSheetData
     */
    private function read(Artifact $system, Option $found = new None()): SystemSheetData
    {
        $files = $this->filesOf($found);

        $tokens = $this->textOf($files, 'tokens.json')->flatMap(SystemTokens::read(...))
            ->getOrCall(SystemTokens::none(...));

        $rules = $this->textOf($files, SystemContent::RULES_FILE);
        $taken = $rules->filter($this->isTaken(...));
        $rulesTaken = $taken->isDefined();
        $hasFontFile = $files->contains(static fn (ArtifactFile $file): bool => $file->type->is(ArtifactFileType::Font));

        return new SystemSheetData(
            $tokens->themes(),
            $this->coloursOf($tokens),
            $tokens->families(),
            $hasFontFile,
            $this->stylesOf($tokens),
            $this->measuresOf($tokens, 'radius'),
            $this->measuresOf($tokens, 'spacing'),
            $this->shadowsOf($tokens),
            $this->measuresOf($tokens, 'size'),
            $this->componentsOf($files),
            $taken->flatMap($this->readme->summaryOf(...)),
            $taken,
            $taken->map(fn (string $text): string => $this->htmlOf($system, $text)),
            $taken->map($this->outlineOf(...))->getOrElse([]),
            $this->rulesLineCount($taken),
            $rulesTaken,
        );
    }

    /**
     * Whether the rules of a system are written and have no fault.
     */
    private function isTaken(string $rules): bool
    {
        return $this->rules->faultIn($rules)->isEmpty();
    }

    /**
     * @param  SystemTokens  $tokens
     * @return list<SheetColourData>
     */
    private function coloursOf(SystemTokens $tokens): array
    {
        return array_map(
            fn (SystemToken $token): SheetColourData => new SheetColourData(
                $token->name,
                $token->usage,
                $this->themedValuesOf($token, $tokens),
            ),
            $tokens->colours(),
        );
    }

    /**
     * @param  SystemTokens  $tokens
     * @return list<SheetShadowData>
     */
    private function shadowsOf(SystemTokens $tokens): array
    {
        return array_map(
            fn (SystemToken $token): SheetShadowData => new SheetShadowData(
                $token->name,
                $this->themedValuesOf($token, $tokens),
            ),
            $tokens->group('shadow'),
        );
    }

    /**
     * The value of the token in each theme, or the one value of a system without themes.
     *
     * @param  SystemToken  $token
     * @param  SystemTokens  $tokens
     * @return array<string, string>
     */
    private function themedValuesOf(SystemToken $token, SystemTokens $tokens): array
    {
        $values = [];

        $themes = $tokens->themes() === [] ? [SystemToken::EVERY_THEME] : $tokens->themes();

        foreach ($themes as $theme) {
            foreach ($token->valueIn($theme) as $value) {
                $values[$theme] = $value;
            }
        }

        return $values;
    }

    /**
     * @param  SystemTokens  $tokens
     * @return list<SystemStepData>
     */
    private function stylesOf(SystemTokens $tokens): array
    {
        return array_map(
            static fn (SystemTextStyle $style): SystemStepData => new SystemStepData(
                $style->name,
                $style->size,
                $style->weight,
                $style->isMono,
                $style->sample,
            ),
            $tokens->textStyles(),
        );
    }

    /**
     * @param  SystemTokens  $tokens
     * @param  string  $group
     * @return list<SystemMeasureData>
     */
    private function measuresOf(SystemTokens $tokens, string $group): array
    {
        $theme = $tokens->themes()[0] ?? SystemToken::EVERY_THEME;

        return array_map(
            static fn (SystemToken $token): SystemMeasureData => new SystemMeasureData(
                $token->name,
                $token->valueIn($theme),
            ),
            $tokens->group($group),
        );
    }

    /**
     * @param  string  $rules
     * @return list<OutlineEntryData>
     */
    private function outlineOf(string $rules): array
    {
        $entries = [];

        foreach (SafeMarkdown::outlineOf($rules) as $entry) {
            $entries[] = new OutlineEntryData($entry->level, $entry->text, $entry->anchor);
        }

        return $entries;
    }

    /**
     * Each component by its name, in the order of the alphabet.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @return array<string, SheetComponentData>
     */
    private function componentsOf(Collection $files): array
    {
        $components = [];

        foreach ($this->content->componentsOf($files->keys()->values()->all()) as $name) {
            if (in_array(mb_strtolower($name), self::NOT_COMPONENTS, true)) {
                continue;
            }

            $preview = $files->get("components/{$name}/preview.html");
            $readme = $files->get("components/{$name}/README.md");

            $digests = array_map(
                static fn (ArtifactFile $file): string => $file->digest,
                array_filter([$preview, $readme]),
            );

            $components[$name] = new SheetComponentData(
                $this->groupOfPreview(Option::fromValue($preview)),
                $this->textOf($files, "components/{$name}/README.md")->flatMap($this->readme->summaryOf(...)),
                $preview !== null,
                implode($digests),
            );
        }

        return $components;
    }

    /**
     * The group the first line of a preview names, without the words before its last colon or slash.
     *
     * @param  string  $preview
     * @return Option<string>
     */
    private function groupOf(string $preview): Option
    {
        if (preg_match(self::GROUP, $preview, $found) !== 1) {
            return new None();
        }

        $parts = preg_split('/[:\/]/', $found[1]) ?: [$found[1]];

        return Option::fromValue(trim((string) array_last($parts)));
    }

    /**
     * @param  Option<ArtifactVersion>  $found
     * @return Collection<string, ArtifactFile>
     */
    private function filesOf(Option $found = new None()): Collection
    {
        return $found->map(static fn (ArtifactVersion $kept): Collection => $kept->files())
            ->getOrCall(static fn (): Collection => new Collection());
    }

    /**
     * The text of a file of the version; none when it has none of the name, it is empty or it is no text.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @param  string  $name
     * @return Option<string>
     */
    private function textOf(Collection $files, string $name): Option
    {
        return Option::fromValue($files->get($name))
            ->map(fn (ArtifactFile $file): string => $this->disk->read($file->digest))
            ->filter(static fn (string $text): bool => mb_check_encoding($text, 'UTF-8'))
            ->flatMap(Option::fromValue(...));
    }

    /**
     * How many lines the rules that were taken have.
     *
     * @param  Option<string>  $taken
     * @return int
     */
    private function rulesLineCount(Option $taken = new None()): int
    {
        if ($taken->isEmpty()) {
            return 0;
        }

        return count($this->rules->lines($taken));
    }

    /**
     * The group the preview names.
     *
     * @param  Option<ArtifactFile>  $preview
     * @return Option<string>
     */
    private function groupOfPreview(Option $preview = new None()): Option
    {
        return $preview->flatMap(fn (ArtifactFile $file): Option => $this->groupOf($this->disk->read($file->digest)));
    }
}
