<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Support\SafeMarkdown;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemContent;
use Domain\Artifacts\System\SystemReadme;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Collection;

/**
 * What the page of a design system shows of one version: its colours, type, shape, components and rules. A version never
 * changes, so each is read from its files once and kept.
 *
 * @phpstan-type SystemSheet array{
 *     themes: list<string>,
 *     colours: list<array{name: string, usage: list<string>, values: array<string, string>}>,
 *     families: array<string, string>,
 *     hasFontFile: bool,
 *     styles: list<array{name: string, size: string, weight: int, isMono: bool, sample: list<string>}>,
 *     radius: list<array{name: string, value: string}>,
 *     spacing: list<array{name: string, value: string}>,
 *     shadows: list<array{name: string, values: array<string, string>}>,
 *     sizes: list<array{name: string, value: string}>,
 *     components: array<string, array{group: string, summary: list<string>, hasPreview: bool, digest: string}>,
 *     tagline: list<string>,
 *     rules: list<string>,
 *     rulesHtml: string,
 *     outline: list<array{level: int, text: string, anchor: string}>,
 *     rulesLines: int,
 *     rulesTaken: bool
 * }
 */
final readonly class SystemCatalog
{
    private const string CACHE_KEY = 'artifacts.system-catalog.1.';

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
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return SystemSheet
     */
    public function of(Artifact $system, int $version): array
    {
        $found = $system->versionNumbered($version);
        $versionId = $found->map(static fn (ArtifactVersion $kept): string => $kept->id)->getOrElse('');

        return $this->cache->rememberForever(self::CACHE_KEY.$versionId, fn (): array => $this->read($system, $found));
    }

    /**
     * The README of one component of the version, its sections made into safe HTML.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @param  string  $name  of a component the version has
     * @return list<array{title: string, html: string, rows: int}>
     */
    public function sectionsOf(Artifact $system, int $version, string $name): array
    {
        $found = $system->versionNumbered($version);
        $versionId = $found->map(static fn (ArtifactVersion $kept): string => $kept->id)->getOrElse('');

        return $this->cache->rememberForever(
            self::COMPONENT_KEY.$versionId.'.'.$name,
            fn (): array => $this->readSections($system, "components/{$name}/README.md", $found),
        );
    }

    /**
     * @param  Artifact  $system
     * @param  string  $path
     * @param  Option<ArtifactVersion>  $found
     * @return list<array{title: string, html: string, rows: int}>
     */
    private function readSections(Artifact $system, string $path, Option $found = new None()): array
    {
        $files = $this->filesOf($found);
        $text = $this->textOf($files, $path);

        return array_map(
            fn (array $section): array => [
                'title' => $section['title'],
                'html' => $this->htmlOf($system, $section['text']),
                'rows' => $section['rows'],
            ],
            $this->readme->sectionsOf($text),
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
     * @return SystemSheet
     */
    private function read(Artifact $system, Option $found = new None()): array
    {
        $files = $this->filesOf($found);
        $tokens = SystemTokens::read($this->textOf($files, 'tokens.json'));
        $rules = $this->textOf($files, SystemContent::RULES_FILE);
        $isTaken = $this->isTaken($rules);

        $values = [
            'themes' => [],
            'colours' => [],
            'families' => [],
            'hasFontFile' => $files->contains(
                static fn (ArtifactFile $file): bool => $file->type->is(ArtifactFileType::Font),
            ),
            'styles' => [],
            'radius' => [],
            'spacing' => [],
            'shadows' => [],
            'sizes' => [],
        ];

        foreach ($tokens as $read) {
            $values = [...$values, ...$this->valuesOf($read)];
        }

        return [
            ...$values,
            'components' => $this->componentsOf($files),
            'tagline' => $this->tagline($isTaken, $rules),
            'rules' => $isTaken ? [$rules] : [],
            'rulesHtml' => $this->rulesHtml($isTaken, $system, $rules),
            'outline' => $this->outline($isTaken, $rules),
            'rulesLines' => $this->rulesLineCount($isTaken, $rules),
            'rulesTaken' => $isTaken,
        ];
    }

    /**
     * Whether the rules of a system are written and have no fault.
     */
    private function isTaken(string $rules): bool
    {
        return $rules !== '' && $this->rules->faultIn($rules)->isEmpty();
    }

    /**
     * @param  SystemTokens  $tokens
     * @return array{
     *     themes: list<string>,
     *     colours: list<array{name: string, usage: list<string>, values: array<string, string>}>,
     *     families: array<string, string>,
     *     styles: list<array{name: string, size: string, weight: int, isMono: bool, sample: list<string>}>,
     *     radius: list<array{name: string, value: string}>,
     *     spacing: list<array{name: string, value: string}>,
     *     shadows: list<array{name: string, values: array<string, string>}>,
     *     sizes: list<array{name: string, value: string}>
     * }
     */
    private function valuesOf(SystemTokens $tokens): array
    {
        $themes = $tokens->themes() === [] ? [''] : $tokens->themes();
        $colours = [];

        foreach ($tokens->colours() as $token) {
            $values = [];

            foreach ($themes as $theme) {
                $values[$theme] = $token->valueIn($theme);
            }

            $colours[] = [
                'name' => $token->name,
                'usage' => [...$token->usage],
                'values' => $values,
            ];
        }

        $styles = [];

        foreach ($tokens->textStyles() as $style) {
            $styles[] = [
                'name' => $style->name,
                'size' => $style->size,
                'weight' => $style->weight,
                'isMono' => $style->isMono,
                'sample' => [...$style->sample],
            ];
        }

        $shadows = [];

        foreach ($tokens->group('shadow') as $token) {
            $values = [];

            foreach ($themes as $theme) {
                $values[$theme] = $token->valueIn($theme);
            }

            $shadows[] = [
                'name' => $token->name,
                'values' => $values,
            ];
        }

        return [
            'themes' => $tokens->themes(),
            'colours' => $colours,
            'families' => $tokens->families(),
            'styles' => $styles,
            'radius' => $this->measuresOf($tokens, 'radius'),
            'spacing' => $this->measuresOf($tokens, 'spacing'),
            'shadows' => $shadows,
            'sizes' => $this->measuresOf($tokens, 'size'),
        ];
    }

    /**
     * @param  SystemTokens  $tokens
     * @param  string  $group
     * @return list<array{name: string, value: string}>
     */
    private function measuresOf(SystemTokens $tokens, string $group): array
    {
        $measures = [];
        $theme = $tokens->themes()[0] ?? '';

        foreach ($tokens->group($group) as $token) {
            $measures[] = [
                'name' => $token->name,
                'value' => $token->valueIn($theme),
            ];
        }

        return $measures;
    }

    /**
     * @param  string  $rules
     * @return list<array{level: int, text: string, anchor: string}>
     */
    private function outlineOf(string $rules): array
    {
        $entries = [];

        foreach (SafeMarkdown::outlineOf($rules) as $entry) {
            $entries[] = [
                'level' => $entry->level,
                'text' => $entry->text,
                'anchor' => $entry->anchor,
            ];
        }

        return $entries;
    }

    /**
     * Each component by its name, in the order of the alphabet.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @return array<string, array{group: string, summary: list<string>, hasPreview: bool, digest: string}>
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

            $components[$name] = [
                'group' => $this->groupOfPreview($preview),
                'summary' => [...$this->readme->summaryOf($this->textOf($files, "components/{$name}/README.md"))],
                'hasPreview' => $preview !== null,
                'digest' => ($preview->digest ?? '').($readme->digest ?? ''),
            ];
        }

        return $components;
    }

    /**
     * The group the first line of a preview names, without the words before its last colon or slash.
     */
    private function groupOf(string $preview): string
    {
        if (preg_match(self::GROUP, $preview, $found) !== 1) {
            return '';
        }

        $parts = preg_split('/[:\/]/', $found[1]) ?: [''];

        return trim((string) array_last($parts));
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
     * The text of a file of the version; empty when it has none of the name or it is no text.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @param  string  $name
     * @return string
     */
    private function textOf(Collection $files, string $name): string
    {
        $file = $files->get($name);

        if ($file === null) {
            return '';
        }

        $text = $this->disk->read($file->digest);

        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        return '';
    }

    /**
     * The summary of the rules, when they were taken.
     *
     * @param  bool  $isTaken
     * @param  string  $rules
     * @return list<string>
     */
    private function tagline(bool $isTaken, string $rules): array
    {
        if (! $isTaken) {
            return [];
        }

        return [...$this->readme->summaryOf($rules)];
    }

    /**
     * The rules as a page, or nothing when they were not taken.
     */
    private function rulesHtml(bool $isTaken, Artifact $system, string $rules): string
    {
        if (! $isTaken) {
            return '';
        }

        return $this->htmlOf($system, $rules);
    }

    /**
     * The headings of the rules, when they were taken.
     *
     * @param  bool  $isTaken
     * @param  string  $rules
     * @return list<array{level: int, text: string, anchor: string}>
     */
    private function outline(bool $isTaken, string $rules): array
    {
        if (! $isTaken) {
            return [];
        }

        return $this->outlineOf($rules);
    }

    /**
     * How many lines the rules have, when they were taken.
     */
    private function rulesLineCount(bool $isTaken, string $rules): int
    {
        if (! $isTaken) {
            return 0;
        }

        return count($this->rules->lines(Option::fromValue($rules)));
    }

    /**
     * The group the preview names.
     */
    private function groupOfPreview(mixed $preview): string
    {
        if ($preview === null) {
            return '';
        }

        return $this->groupOf($this->disk->read($preview->digest));
    }
}
