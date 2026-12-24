<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PluginPackage;

/**
 * What a release's manifest brings, read once and checked: its files and skills, its checker, its checks with the file
 * patterns each may report on, and the settings it declares.
 */
final readonly class PluginManifest
{
    /**
     * The shape of a check's id.
     */
    private const string CHECK_PATTERN = '/^[a-z][a-z0-9-]{0,63}$/';

    /**
     * @param  int  $protocolVersion
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $checks  the file patterns of each check, by its id
     * @param  array<string, PluginSettingField>  $settings  by their key
     * @param  Option<CheckerDescription>  $checker  none for a plugin that checks nothing
     */
    private function __construct(
        public int $protocolVersion,
        public array $files,
        public array $checks,
        public array $settings,
        public Option $checker = new None(),
    ) {}

    /**
     * The manifest as written; refused for a checker, a check or a setting of an unknown shape.
     *
     * @param  array<array-key, mixed>  $manifest
     * @return self
     */
    public static function of(array $manifest): self
    {
        $files = array_values(array_filter((array) ($manifest['files'] ?? []), is_string(...)));
        $checks = [];
        $settings = [];

        foreach ((array) ($manifest['checks'] ?? []) as $check) {
            [$id, $paths] = self::checkOf($check);

            $checks[$id] = $paths;
        }

        foreach ((array) ($manifest['settings'] ?? []) as $key => $declaration) {
            $settings[(string) $key] = PluginSettingField::declared((string) $key, $declaration);
        }

        $checker = Option::fromArraysValue($manifest, 'checker')
            ->map(CheckerDescription::declared(?, $files));

        return new self((int) ($manifest['protocolVersion'] ?? 0), $files, $checks, $settings, $checker);
    }

    /**
     * The files of the package that are skills.
     *
     * @return list<string>
     */
    public function skills(): array
    {
        return array_values(array_filter($this->files, self::isSkill(...)));
    }

    /**
     * The ids of the release's checks.
     *
     * @return list<string>
     */
    public function checkIds(): array
    {
        return array_keys($this->checks);
    }

    /**
     * The keys of the settings the release declares.
     *
     * @return list<string>
     */
    public function settingKeys(): array
    {
        return array_keys($this->settings);
    }

    /**
     * Every file pattern a check of the release may report on.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $paths = array_merge([], ...array_values($this->checks));

        sort($paths);

        return array_values(array_unique($paths));
    }

    /**
     * The files the check reads: those its checker needs that fit its own patterns, or those of any check for an empty
     * key.
     */
    public function filesToCheck(string $checkId): FilesToCheck
    {
        $needed = $this->checker->map(static fn (CheckerDescription $checker): array => $checker->files);

        return FilesToCheck::every()
            ->narrowedTo($needed->getOrElse([]))
            ->narrowedTo($this->checks[$checkId] ?? $this->paths());
    }

    /**
     * The file in the project that holds the settings of the checker.
     *
     * @return Option<string>
     */
    public function settingsFile(): Option
    {
        return $this->checker->flatMap(static fn (CheckerDescription $checker): Option => $checker->settingsFile);
    }

    /**
     * The keys of the values that do not fit the settings the release declares, also of a setting it does not know.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function misfitsOf(array $values): array
    {
        $misfits = [];

        foreach ($values as $key => $value) {
            $fits = isset($this->settings[$key]) && $this->settings[$key]->accepts($value);

            if (! $fits) {
                $misfits[] = (string) $key;
            }
        }

        return $misfits;
    }

    /**
     * The id and file patterns of one check as the manifest declares it.
     *
     * @param  mixed  $check
     * @return array{string, list<string>}
     */
    private static function checkOf(mixed $check): array
    {
        $fields = is_array($check) ? $check : [];
        $id = $fields['id'] ?? '';
        $paths = $fields['paths'] ?? [];

        $isDeclared = is_string($id) && preg_match(self::CHECK_PATTERN, $id) === 1 && is_array($paths)
            && array_is_list($paths) && array_filter($paths, self::isPattern(...)) === $paths;

        if (! $isDeclared) {
            throw PluginRefused::invalidCheck();
        }

        return [$id, $paths];
    }

    /**
     * Whether the value is a file pattern that stays inside the project.
     */
    public static function isPattern(mixed $value): bool
    {
        return is_string($value) && PluginPackage::isSafe($value);
    }

    /**
     * Whether the path is a skill of the package.
     */
    private static function isSkill(string $path): bool
    {
        return str_starts_with($path, 'skills/');
    }
}
