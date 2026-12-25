<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PackagePath;

/**
 * What a plugin says of its checker: the key of the checker that reads it, the files that checker needs, the file in
 * the project that holds its settings, and the file of the package that describes its rules.
 */
final readonly class CheckerDescription
{
    /**
     * The folders and files that no settings file may lie in or be.
     */
    private const array PRIVATE_NAMES = ['.', '..', '.git', '.journal'];

    /**
     * The key and the files of a checker with an image that names none.
     */
    private const string IMAGE_KEY = 'checker';

    private const array IMAGE_FILES = ['**'];

    /**
     * @param  string  $key
     * @param  non-empty-list<string>  $files  the patterns of the files it needs
     * @param  Option<string>  $settingsFile  relative to the project
     * @param  Option<string>  $rulesFile  relative to the package
     * @param  Option<CheckImage>  $checkImage  the one the plugin brings; none for a checker of the journal
     */
    private function __construct(
        public string $key,
        public array $files,
        public Option $settingsFile = new None(),
        public Option $rulesFile = new None(),
        public Option $checkImage = new None(),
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

        $checkImage = Option::fromArraysValue($fields, 'image')
            ->map(static fn (mixed $image): CheckImage => CheckImage::declared($image, $fields['command'] ?? null));

        if ($checkImage->isDefined()) {
            $fields = [
                'key' => self::IMAGE_KEY,
                'files' => self::IMAGE_FILES,
                ...$fields,
            ];
        }

        $key = $fields['key'] ?? null;
        $files = array_values((array) ($fields['files'] ?? []));
        $settingsFile = Option::fromArraysValue($fields, 'settings');
        $rulesFile = Option::fromArraysValue($fields, 'rules');

        $hasFiles = $files !== [] && array_all($files, PackagePath::isPattern(...));

        $misplaced = [
            ...$settingsFile->filterNot(self::isSettingsFile(...)),
            ...$rulesFile->filterNot(in_array(?, $packageFiles, true)),
        ];

        $isValid = PluginManifest::isKey($key) && $hasFiles && $misplaced === [];

        if (! $isValid) {
            throw PluginRefused::invalidChecker();
        }

        return new self($key, $files, $settingsFile, $rulesFile, $checkImage);
    }

    /**
     * Whether the value is the path of a file in the project a checker may read its settings from. It may be hidden.
     */
    private static function isSettingsFile(mixed $path): bool
    {
        return is_string($path)
            && preg_match('#^/|//|/$|^$|[\\\\\x00-\x1f]#D', $path) === 0
            && array_intersect(explode('/', $path), self::PRIVATE_NAMES) === [];
    }
}
