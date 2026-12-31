<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit;

use App\Engine\Extensions\Fit\Dto\LeftOutPackage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Filesystem\Filesystem;
use Throwable;

/**
 * The results of the trials of the extensions for this build of the journal, kept beside its other cached files.
 */
final readonly class FitFile
{
    public const string FILE = 'bootstrap/cache/extension-fit.json';

    public function __construct(private Filesystem $files) {}

    /**
     * Whether this version of the package was tried.
     */
    public function hasTried(string $package, string $version): bool
    {
        return ($this->entries()[$package]['version'] ?? null) === $version;
    }

    /**
     * What this version of the package misses; none when it fits or was not tried.
     *
     * @param  string  $package
     * @param  string  $version
     * @return Option<string>
     */
    public function faultOf(string $package, string $version): Option
    {
        if (! $this->hasTried($package, $version)) {
            return new None();
        }

        return Option::fromValue($this->entries()[$package]['fault'] ?? null)->filter(filled(...));
    }

    /**
     * Each package of Composer that does not fit, by its latest trial.
     *
     * @return list<LeftOutPackage>
     */
    public function leftOutOfComposer(): array
    {
        $found = [];

        foreach ($this->entries() as $package => $entry) {
            $isFromComposer = $entry['isFromComposer'] ?? false;
            $missing = Option::fromValue($entry['fault'] ?? null)->filter(filled(...));

            if ($isFromComposer && $missing->isDefined() && isset($entry['version'])) {
                $found[] = new LeftOutPackage($package, $entry['version'], $missing->get());
            }
        }

        return $found;
    }

    /**
     * Keeps the result of one trial; no fault means it fits.
     *
     * @param  string  $package
     * @param  string  $version
     * @param  bool  $isFromComposer  whether Composer holds the package, not the journal
     * @param  Option<string>  $fault
     * @return void
     */
    public function keep(
        string $package,
        string $version,
        bool $isFromComposer = false,
        Option $fault = new None(),
    ): void {
        $entry = [
            'version' => $version,
            'fault' => $fault->getOrElse(null),
            'isFromComposer' => $isFromComposer,
        ];

        $entries = [
            ...$this->entries(),
            $package => $entry,
        ];

        $this->files->ensureDirectoryExists(dirname(base_path(self::FILE)));

        $this->files->replace(base_path(self::FILE), json_encode($entries, JSON_THROW_ON_ERROR));
    }

    /**
     * Each entry of the file by its package; none for a file that is missing or cannot be read.
     *
     * @return array<string, array{version?: string, fault?: string|null, isFromComposer?: bool}>
     */
    private function entries(): array
    {
        $path = base_path(self::FILE);

        if (! $this->files->exists($path)) {
            return [];
        }

        try {
            return array_filter($this->files->json($path, JSON_THROW_ON_ERROR), is_array(...));
        } catch (Throwable) {
            return [];
        }
    }
}
