<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\System\SystemContent;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Contracts\Cache\Repository;

/**
 * What one version of a design system gives an agent that draws with it: its values and the names of its components
 * with their classes, which never change for that version.
 */
final readonly class SystemDigest
{
    private const string CACHE_KEY = 'artifacts.system-digest.';

    private const int CLASS_LIMIT = 8;

    private const int RULES_BYTE_LIMIT = 48 * 1024;

    private const int VALUE_LIMIT = 120;

    public function __construct(
        private ArtifactDisk $disk,
        private SystemContent $content,
        private Repository $cache,
    ) {}

    /**
     * The values and components of the version.
     *
     * @param  Artifact  $system
     * @param  int  $version
     * @return array{values: array<string, mixed>, components: list<string>}
     */
    public function of(Artifact $system, int $version): array
    {
        $versionId = $system->versionNumbered($version)->map(static fn ($found): string => $found->id)->getOrElse('');

        return $this->cache->rememberForever(self::CACHE_KEY.$versionId, fn (): array => $this->read($system, $version));
    }

    /**
     * The rules of the version, up to what one answer takes.
     */
    public function rulesOf(Artifact $system, int $version): string
    {
        $rules = $system->filesAt($version)->get(SystemContent::RULES_FILE);

        if ($rules === null) {
            return '';
        }

        return mb_strcut($this->disk->read($rules->digest), 0, self::RULES_BYTE_LIMIT);
    }

    /**
     * @param  Artifact  $system
     * @param  int  $version
     * @return array{values: array<string, mixed>, components: list<string>}
     */
    private function read(Artifact $system, int $version): array
    {
        $files = $system->filesAt($version);
        $tokens = $files->get('tokens.json');
        $values = [];

        foreach ($this->tokensOf(Option::fromValue($tokens)) as $read) {
            $values = self::shortened($read->values());
        }

        $sheet = $files->first(static fn (ArtifactFile $file): bool => $file->type->is(ArtifactFileType::Bundle));
        $classes = $sheet === null ? [] : $this->content->classesOf($this->disk->read($sheet->digest));

        return [
            'values' => $values,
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
     * The values with each text cut to a length no value needs to pass.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    private static function shortened(array $values): array
    {
        $short = [];

        foreach ($values as $name => $value) {
            $short[(string) $name] = is_array($value)
                ? self::shortened($value)
                : mb_substr((string) $value, 0, self::VALUE_LIMIT);
        }

        return $short;
    }
}
