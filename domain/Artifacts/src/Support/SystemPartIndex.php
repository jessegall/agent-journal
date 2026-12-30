<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\System\CssValue;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemContent;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * What one version of a design system holds, worked out once and kept: its components, its values and its rules.
 *
 * @phpstan-type SystemPart array{
 *     name: string,
 *     group: string,
 *     summary: string,
 *     lead: string,
 *     classes: list<string>,
 *     allClasses: list<string>,
 *     files: list<string>,
 * }
 * @phpstan-type SystemEntries array{
 *     parts: list<SystemPart>,
 *     values: array<string, array<string, string>|string>,
 *     valuesNotGiven: int,
 *     rules: list<array{under: string, text: string}>,
 *     rulesText: list<string>,
 * }
 */
final readonly class SystemPartIndex
{
    private const string CACHE_KEY = 'artifacts.system-parts.1.';

    private const int CLASS_LIMIT = 8;

    private const int LEAD_LINES = 8;

    private const int SUMMARY_WIDTH = 160;

    private const string CARD_GROUP = '/\A\s*<!--\s*@dsCard\b[^>]*?\bgroup="([^"]{1,80})"/';

    private const string PATH_GROUP = '/\A[^`#|<>()\[\]]{1,40} \/ [^`#|<>()\[\]]{1,60}\z/u';

    public function __construct(
        private ArtifactDisk $disk,
        private SystemContent $content,
        private Repository $cache,
        private RulesText $rules,
        private CssValue $cssValue,
    ) {}

    /**
     * The components, values and rules of the version; all empty for one the system does not keep.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return SystemEntries
     */
    public function of(Artifact $system, int $version): array
    {
        return $this->cache->rememberForever(
            self::CACHE_KEY."{$system->id}@{$version}",
            fn (): array => $this->read($system->versionNumbered($version)),
        );
    }

    /**
     * @param  Option<ArtifactVersion>  $found
     * @return SystemEntries
     */
    private function read(Option $found = new None()): array
    {
        $files = $found->map(static fn (ArtifactVersion $kept): Collection => $kept->files())
            ->getOrCall(static fn (): Collection => new Collection())
            ->all();

        $values = [];
        $notGiven = 0;

        foreach ($this->tokensOf(Option::fromValue($files['tokens.json'] ?? null)) as $tokens) {
            $values = $this->given($tokens->values(), $notGiven);
        }

        $rules = $this->takenRules(Option::fromValue($files[SystemContent::RULES_FILE] ?? null));

        return [
            'parts' => $this->partsOf($files),
            'values' => $values,
            'valuesNotGiven' => $notGiven,
            'rules' => $this->rulesIn($rules),
            'rulesText' => $rules->map(static fn (string $text): array => [$text])->getOrElse([]),
        ];
    }

    /**
     * Each component with the classes of the stylesheet its preview uses; those most previews use are not its own.
     *
     * @param  array<string, ArtifactFile>  $files
     * @return list<SystemPart>
     */
    private function partsOf(array $files): array
    {
        $sheet = array_find($files, static fn (ArtifactFile $file): bool => $file->type->is(ArtifactFileType::Bundle));
        $classes = $this->classesOfSheet($sheet);
        $names = $this->content->componentsOf(array_keys($files));
        $previews = [];
        $used = [];

        foreach ($names as $name) {
            $preview = $files["components/{$name}/preview.html"] ?? null;

            $previews[$name] = $this->previewText($preview);

            $used[$name] = array_values(array_intersect($this->content->classesUsed($previews[$name]), $classes));
        }

        $counts = array_count_values(array_merge(...array_values($used)));
        $most = max(2, intdiv(count($names), 4));
        $parts = [];

        foreach ($names as $name) {
            $own = array_values(array_filter(
                $used[$name],
                static fn (string $class): bool => $counts[$class] <= $most,
            ));

            $parts[] = $this->partOf($name, $files, $previews[$name], array_slice($own, 0, self::CLASS_LIMIT), $own);
        }

        return $parts;
    }

    /**
     * @param  string  $name
     * @param  array<string, ArtifactFile>  $files
     * @param  string  $preview
     * @param  list<string>  $classes
     * @param  list<string>  $allClasses
     * @return SystemPart
     */
    private function partOf(string $name, array $files, string $preview, array $classes, array $allClasses): array
    {
        $readme = $files["components/{$name}/README.md"] ?? null;
        $lines = $this->readmeLines($readme);
        $summary = array_find($lines, static fn (string $line): bool => ! str_starts_with($line, '#')) ?? '';
        $paths = ["components/{$name}/README.md", "components/{$name}/preview.html"];

        return [
            'name' => $name,
            'group' => $this->groupOf($preview, $lines),
            'summary' => Str::limit($summary, self::SUMMARY_WIDTH),
            'lead' => implode(' ', array_slice($lines, 0, self::LEAD_LINES)),
            'classes' => $classes,
            'allClasses' => $allClasses,
            'files' => array_values(array_filter($paths, static fn (string $path): bool => isset($files[$path]))),
        ];
    }

    /**
     * The group the preview names, else the path such as "Components / Fields" the text names; empty for neither.
     *
     * @param  string  $preview
     * @param  list<string>  $lines
     * @return string
     */
    private function groupOf(string $preview, array $lines): string
    {
        if (preg_match(self::CARD_GROUP, $preview, $found) === 1) {
            return $this->plain($found[1]);
        }

        $path = array_find(
            array_slice($lines, 0, self::LEAD_LINES),
            static fn (string $line): bool => preg_match(self::PATH_GROUP, $line) === 1,
        );

        return $path ?? '';
    }

    /**
     * The lines of a text that hold words, without its markup.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function linesOf(string $text): array
    {
        $lines = array_map($this->plain(...), explode("\n", mb_scrub($text, 'UTF-8')));

        return array_values(array_filter(
            $lines,
            static fn (string $line): bool => $line !== '' && ! str_starts_with($line, '<!--') && $line !== '---',
        ));
    }

    /**
     * One line with links as their words and without marks or characters nobody sees.
     */
    private function plain(string $line): string
    {
        $words = Str::replaceMatches('/\[([^\]]*)\]\([^)]*\)/', '$1', $line);
        $unmarked = Str::replaceMatches('/[*`]|\p{C}/u', '', $words);

        return trim($unmarked);
    }

    /**
     * The text of the rules; none without one or when it is not taken.
     *
     * @param  Option<ArtifactFile>  $file
     * @return Option<string>
     */
    private function takenRules(Option $file = new None()): Option
    {
        return $file->map(fn (ArtifactFile $found): string => $this->disk->read($found->digest))
            ->filter(fn (string $rules): bool => $this->rules->faultIn($rules)->isEmpty());
    }

    /**
     * Each rule with the heading it stands under.
     *
     * @param  Option<string>  $text
     * @return list<array{under: string, text: string}>
     */
    private function rulesIn(Option $text = new None()): array
    {
        $found = [];
        $heading = '';

        foreach ($this->rules->lines($text) as $line) {
            if ($line['type'] === 'heading') {
                $heading = $line['text'];
            } else {
                $found[] = [
                    'under' => $heading,
                    'text' => $line['text'],
                ];
            }
        }

        return $found;
    }

    /**
     * @param  Option<ArtifactFile>  $file
     * @return Option<SystemTokens>
     */
    private function tokensOf(Option $file = new None()): Option
    {
        return $file->flatMap(
            fn (ArtifactFile $found): Option => SystemTokens::read($this->disk->read($found->digest)),
        );
    }

    /**
     * The values that are values of CSS, and how many others there are.
     *
     * @param  array<array-key, mixed>  $values
     * @param  int  $notGiven
     * @return array<string, mixed>
     */
    private function given(array $values, int &$notGiven): array
    {
        $given = [];

        foreach ($values as $name => $value) {
            if (is_array($value)) {
                $inside = $this->given($value, $notGiven);

                if ($inside !== []) {
                    $given[(string) $name] = $inside;
                }
            } elseif ($this->cssValue->is((string) $value)) {
                $given[(string) $name] = (string) $value;
            } else {
                $notGiven++;
            }
        }

        return $given;
    }

    /**
     * The classes the style sheet has.
     *
     * @param  mixed  $sheet
     * @return list<string>
     */
    private function classesOfSheet(mixed $sheet): array
    {
        if ($sheet === null) {
            return [];
        }

        return $this->content->classesOf($this->disk->read($sheet->digest));
    }

    /**
     * The text of the preview.
     */
    private function previewText(mixed $preview): string
    {
        if ($preview === null) {
            return '';
        }

        return $this->disk->read($preview->digest);
    }

    /**
     * The lines of the readme.
     *
     * @param  mixed  $readme
     * @return list<string>
     */
    private function readmeLines(mixed $readme): array
    {
        if ($readme === null) {
            return [];
        }

        return $this->linesOf($this->disk->read($readme->digest));
    }
}
