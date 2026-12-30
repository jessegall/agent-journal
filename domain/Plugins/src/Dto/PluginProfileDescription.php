<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\DeclaredValue;

/**
 * A profile a plugin declares for agents that do its work: its name, the skills they read first, which of the plugin's
 * tools they have and what else they may do.
 */
final readonly class PluginProfileDescription
{
    public const string READS_FILES = 'files.read';

    public const string EDITS_FILES = 'files.edit';

    public const string COMMITS = 'git.commit';

    private const array PERMISSIONS = [self::READS_FILES, self::EDITS_FILES, self::COMMITS];

    private const array KNOWN_FIELDS = ['key', 'name', 'description', 'skills', 'tools', 'may'];

    private const int NAME_LIMIT = 80;

    private const int DESCRIPTION_LIMIT = 100;

    private const string KEY_PATTERN = '/^[a-z][a-z0-9-]{0,39}$/';

    /**
     * What stands in a refusal for a profile without a key, which no key can be.
     */
    private const string UNNAMED = '?';

    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $description
     * @param  list<string>  $skills  files of the package
     * @param  non-empty-list<string>  $tools  ids of the plugin's tools
     * @param  list<string>  $may
     */
    private function __construct(
        public string $key,
        public string $name,
        public string $description,
        public array $skills,
        public array $tools,
        public array $may,
    ) {}

    /**
     * The profile as the manifest declares it; refused with a field or permission the journal does not know, without a
     * tool, or with a skill or tool the package lacks.
     *
     * @param  mixed  $declared
     * @param  list<string>  $files  those of the package
     * @param  list<string>  $toolIds  those the plugin declares
     * @return self
     */
    public static function declared(mixed $declared, array $files, array $toolIds): self
    {
        $fields = is_array($declared) ? $declared : [];
        $key = is_string($fields['key'] ?? null) ? $fields['key'] : self::UNNAMED;
        $skills = $fields['skills'] ?? [];
        $tools = $fields['tools'] ?? [];
        $may = $fields['may'] ?? [];

        $isDeclared = array_diff(array_keys($fields), self::KNOWN_FIELDS) === []
            && preg_match(self::KEY_PATTERN, $key) === 1
            && DeclaredValue::isText($fields['name'] ?? null, self::NAME_LIMIT)
            && DeclaredValue::isText($fields['description'] ?? null, self::DESCRIPTION_LIMIT)
            && self::isAmong($skills, $files)
            && self::isAmong($tools, $toolIds)
            && $tools !== []
            && self::isAmong($may, self::PERMISSIONS);

        if (! $isDeclared) {
            throw PluginRefused::invalidProfile($key);
        }

        return new self(
            $key,
            $fields['name'],
            $fields['description'],
            $skills,
            $tools,
            $may,
        );
    }

    /**
     * Whether its agents may do this.
     */
    public function allows(string $permission): bool
    {
        return in_array($permission, $this->may, true);
    }

    /**
     * Whether the value is a list of which each item is one of those known.
     *
     * @param  mixed  $value
     * @param  list<string>  $known
     * @return bool
     */
    private static function isAmong(mixed $value, array $known): bool
    {
        return is_array($value) && array_is_list($value)
            && array_all($value, self::isKnown(?, $known));
    }

    /**
     * Whether the item is one of those known.
     *
     * @param  mixed  $item
     * @param  list<string>  $known
     * @return bool
     */
    private static function isKnown(mixed $item, array $known): bool
    {
        return in_array($item, $known, true);
    }
}
