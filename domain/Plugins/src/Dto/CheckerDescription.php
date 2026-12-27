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
     * The shape of the words on its button: one line of at most 30 characters, without a space at either end.
     */
    private const string LABEL_SHAPE = '/^\S(?:[^\p{C}\p{Zl}\p{Zp}]{0,28}\S)?$/uD';

    /**
     * The most words of the command that finds the folders of a project, and the shape of each.
     */
    private const int SEARCH_WORDS_LIMIT = 10;

    private const string SEARCH_WORD_SHAPE = '/^(?:\{project}|[\w.:=-]{1,100})$/D';

    /**
     * @param  string  $key
     * @param  non-empty-list<string>  $files  the patterns of the files it needs
     * @param  Option<string>  $settingsFile  relative to the project
     * @param  Option<string>  $rulesFile  relative to the package
     * @param  Option<CheckImage>  $checkImage  the one the plugin brings; none for a checker of the journal
     * @param  Option<string>  $label  the words on the button that starts it
     * @param  Option<non-empty-list<string>>  $folderSearch  the words of its command that finds the folders of a project
     * @param  Option<non-empty-list<string>>  $newFolderSearch  those of the command a user has it look anew with
     * @param  Option<string>  $folderSearchLabel  the words on the button for that
     */
    private function __construct(
        public string $key,
        public array $files,
        public Option $settingsFile = new None(),
        public Option $rulesFile = new None(),
        public Option $checkImage = new None(),
        public Option $label = new None(),
        public Option $folderSearch = new None(),
        public Option $newFolderSearch = new None(),
        public Option $folderSearchLabel = new None(),
    ) {}

    /**
     * The checker as the manifest declares it; refused without a key or files, with a path that leads outside, with rules
     * in a file the package does not name, with a label that does not fit a button, or with a command to find folders that
     * is no list of plain words.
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
        $label = Option::fromArraysValue($fields, 'label');
        $folderSearch = Option::fromArraysValue($fields, 'detect');
        $newFolderSearch = Option::fromArraysValue($fields, 'detect_again');
        $folderSearchLabel = Option::fromArraysValue($fields, 'detect_label');

        $hasFiles = $files !== [] && array_all($files, PackagePath::isPattern(...));

        $misfits = [
            ...$settingsFile->filterNot(self::isSettingsFile(...)),
            ...$rulesFile->filterNot(in_array(?, $packageFiles, true)),
            ...$label->filterNot(self::isLabel(...)),
            ...$folderSearch->filterNot(self::isCommand(...)),
            ...$newFolderSearch->filterNot(self::isCommand(...)),
            ...$folderSearchLabel->filterNot(self::isLabel(...)),
        ];

        $isValid = PluginManifest::isKey($key) && $hasFiles && $misfits === [];

        if (! $isValid) {
            throw PluginRefused::invalidChecker();
        }

        return new self(
            $key,
            $files,
            $settingsFile,
            $rulesFile,
            $checkImage,
            $label,
            $folderSearch,
            $newFolderSearch,
            $folderSearchLabel,
        );
    }

    /**
     * Whether the value fits the button that starts the check.
     */
    private static function isLabel(mixed $label): bool
    {
        return is_string($label) && preg_match(self::LABEL_SHAPE, $label) === 1;
    }

    /**
     * Whether the value is a command of plain words.
     */
    private static function isCommand(mixed $words): bool
    {
        return is_array($words)
            && array_is_list($words)
            && $words !== []
            && count($words) <= self::SEARCH_WORDS_LIMIT
            && array_all($words, self::isCommandWord(...));
    }

    /**
     * Whether the value is one plain word of a command.
     */
    private static function isCommandWord(mixed $word): bool
    {
        return is_string($word) && preg_match(self::SEARCH_WORD_SHAPE, $word) === 1;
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
