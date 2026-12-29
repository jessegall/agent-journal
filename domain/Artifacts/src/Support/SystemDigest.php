<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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

/**
 * What one version of a design system gives an agent that draws with it: its values and the names of its components
 * with their classes, which never change for that version.
 */
final readonly class SystemDigest
{
    private const string CACHE_KEY = 'artifacts.system-digest.2.';

    private const int CLASS_LIMIT = 8;

    public function __construct(
        private ArtifactDisk $disk,
        private SystemContent $content,
        private Repository $cache,
        private RulesText $rules,
        private CssValue $cssValue,
    ) {}

    /**
     * The values and components of the version.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return array{values: array<string, mixed>, valuesNotGiven: int, components: list<string>}
     */
    public function of(Artifact $system, int $version): array
    {
        $found = $system->versionNumbered($version);
        $versionId = $found->map(static fn (ArtifactVersion $kept): string => $kept->id)->getOrElse('');

        return $this->cache->rememberForever(self::CACHE_KEY.$versionId, fn (): array => $this->read($found));
    }

    /**
     * The rules of the version; none when it has none or they are not taken.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return Option<string>
     */
    public function rulesOf(Artifact $system, int $version): Option
    {
        $rules = $system->filesAt($version)->get(SystemContent::RULES_FILE);

        if ($rules === null) {
            return new None();
        }

        $text = $this->disk->read($rules->digest);

        if ($this->rules->faultIn($text)->isDefined()) {
            return new None();
        }

        return new Some($text);
    }

    /**
     * @param  Option<ArtifactVersion>  $found
     * @return array{values: array<string, mixed>, valuesNotGiven: int, components: list<string>}
     */
    private function read(Option $found = new None()): array
    {
        $files = $found->map(static fn (ArtifactVersion $kept): Collection => $kept->files())
            ->getOrCall(static fn (): Collection => new Collection());
        $tokens = $files->get('tokens.json');
        $values = [];
        $notGiven = 0;

        foreach ($this->tokensOf(Option::fromValue($tokens)) as $read) {
            $values = $this->given($read->values(), $notGiven);
        }

        $sheet = $files->first(static fn (ArtifactFile $file): bool => $file->type->is(ArtifactFileType::Bundle));
        $classes = $sheet === null ? [] : $this->content->classesOf($this->disk->read($sheet->digest));

        return [
            'values' => $values,
            'valuesNotGiven' => $notGiven,
            'components' => $this->componentsOf($files->all(), $classes),
        ];
    }

    /**
     * Each component with the classes of the stylesheet its preview uses, those that most previews use left out.
     *
     * @param  array<string, ArtifactFile>  $files
     * @param  list<string>  $classes
     * @return list<string>
     */
    private function componentsOf(array $files, array $classes): array
    {
        $names = $this->content->componentsOf(array_keys($files));
        $used = [];

        foreach ($names as $name) {
            $preview = $files["components/{$name}/preview.html"] ?? null;
            $found = $preview === null ? [] : $this->content->classesUsed($this->disk->read($preview->digest));

            $used[$name] = array_values(array_intersect($found, $classes));
        }

        $counts = array_count_values(array_merge(...array_values($used)));
        $most = max(2, intdiv(count($names), 4));

        return array_map(function (string $name) use ($used, $counts, $most): string {
            $own = array_filter($used[$name], static fn (string $class): bool => $counts[$class] <= $most);
            $shown = array_slice(array_values($own), 0, self::CLASS_LIMIT);

            if ($shown === []) {
                return $name;
            }

            return $name.' .'.implode(' .', $shown);
        }, $names);
    }

    /**
     * @param  Option<ArtifactFile>  $file
     * @return Option<SystemTokens>
     */
    private function tokensOf(Option $file = new None()): Option
    {
        return $file->flatMap(fn (ArtifactFile $found): Option => SystemTokens::read($this->disk->read($found->digest)));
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
}
