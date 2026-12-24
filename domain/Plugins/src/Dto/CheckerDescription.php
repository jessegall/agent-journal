<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginPackage;

/**
 * What a plugin says of its checker: the key of the checker that reads it, the files that checker needs, the file in
 * the project that holds its settings, and the file of the package that describes its rules.
 */
final readonly class CheckerDescription
{
    /**
     * The parts of a path that no settings file may lie in or be.
     */
    private const array PRIVATE_PARTS = ['', '.', '..', '.git', '.journal'];

    /**
     * @param  string  $key
     * @param  non-empty-list<string>  $files  the patterns of the files it needs
     * @param  Option<string>  $settingsFile  relative to the project
     * @param  Option<string>  $rulesFile  relative to the package
     */
    private function __construct(
        public string $key,
        public array $files,
        public Option $settingsFile,
        public Option $rulesFile,
    ) {}

    /**
     * The checker as the manifest declares it; refused without a key or files, with a path that leads outside, or with
     * rules in a file the package does not name.
     *
     * @param  mixed  $declared
     * @param  list<string>  $packageFiles
     * @return self
     */
    public static function declared(mixed $declared, array $packageFiles): self
    {
        $fields = is_array($declared) ? $declared : [];
        $key = $fields['key'] ?? '';
        $files = array_values((array) ($fields['files'] ?? []));
        $settingsFile = Option::fromArraysValue($fields, 'settings');
        $rulesFile = Option::fromArraysValue($fields, 'rules');

        $hasFiles = $files !== [] && array_all($files, PluginManifest::isPattern(...));
        $isInPackage = static fn (mixed $file): bool => in_array($file, $packageFiles, true);
        $misplaced = [...$settingsFile->filterNot(self::isSettingsFile(...)), ...$rulesFile->filterNot($isInPackage)];

        if (! PluginPackage::isKey($key) || ! $hasFiles || $misplaced !== []) {
            throw PluginRefused::invalidChecker();
        }

        return new self($key, $files, $settingsFile, $rulesFile);
    }

    /**
     * Whether the value is the path of a file in the project a checker may read its settings from. It may be hidden.
     */
    private static function isSettingsFile(mixed $path): bool
    {
        return is_string($path)
            && preg_match('/[\\\\\x00-\x1f]/', $path) === 0
            && array_intersect(explode('/', $path), self::PRIVATE_PARTS) === [];
    }
}
