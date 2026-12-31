<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\PackagePath;
use Illuminate\Support\Str;

/**
 * What a plugin says of itself, read and checked in this one place: its key, name and version, its files and skills, the
 * permissions it asks for, its checker, its checks with the file patterns each may report on, its settings and its tools.
 */
final readonly class PluginManifest
{
    /**
     * The most files a package may name.
     */
    public const int FILES_LIMIT = 200;

    /**
     * The fields a manifest may hold; any other is refused.
     */
    private const array KNOWN_FIELDS = [
        'key',
        'name',
        'version',
        'manifestVersion',
        'protocolVersion',
        'files',
        'permissions',
        'checker',
        'checks',
        'settings',
        'tools',
        'dashboard',
        'profiles',
    ];

    /**
     * The newest version of the manifest's own format, the first that declares tools and a dashboard.
     */
    private const int TOOLS_VERSION = 2;

    /**
     * The permission of a release that adds tools for agents.
     */
    private const string TOOLS_PERMISSION = 'tools.run';

    /**
     * The permission of a release that brings profiles for agents.
     */
    private const string PROFILES_PERMISSION = 'profiles.publish';

    /**
     * The most profiles of one plugin.
     */
    private const int PROFILES_LIMIT = 3;

    /**
     * The permission of a release that shows a dashboard on the page of a project.
     */
    private const string DASHBOARD_PERMISSION = 'dashboard.show';

    /**
     * The permission of a release that reads the files of a project.
     */
    private const string READ_PERMISSION = 'project.read';

    /**
     * The permission of a release with a tool that reads the files of a project an agent names.
     */
    private const string NAMED_PERMISSION = 'project.read-named';

    /**
     * The permission of a release that checks in an image it brings.
     */
    public const string IMAGE_PERMISSION = 'checks.run-image';

    /**
     * The most tools of one plugin, as every agent of the project reads them all.
     */
    private const int TOOLS_LIMIT = 10;

    /**
     * The permissions a release may request.
     */
    private const array KNOWN_PERMISSIONS = [
        self::READ_PERMISSION,
        self::NAMED_PERMISSION,
        'checks.run',
        self::IMAGE_PERMISSION,
        'skills.publish',
        self::TOOLS_PERMISSION,
        self::DASHBOARD_PERMISSION,
        self::PROFILES_PERMISSION,
    ];

    /**
     * The most characters of a plugin's name that are shown.
     */
    private const int NAME_LIMIT = 80;

    /**
     * The shape of the key of a plugin, which also names its folders, and of a checker.
     */
    private const string KEY_PATTERN = '/^[a-z0-9][a-z0-9-]{0,119}$/';

    /**
     * The shape of a check's id.
     */
    private const string CHECK_PATTERN = '/^[a-z][a-z0-9-]{0,63}$/';

    /**
     * @param  array<array-key, mixed>  $fields  as written
     * @param  string  $key  the stable key of the plugin
     * @param  string  $name
     * @param  string  $version  that of the release
     * @param  int  $manifestVersion  the version of the manifest's own format
     * @param  int  $protocolVersion  the version of the protocol the plugin speaks with the journal
     * @param  list<string>  $permissions
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $checks  the file patterns of each check, by its id
     * @param  array<string, PluginSettingField>  $settings  by their key
     * @param  list<PluginToolDescription>  $tools
     * @param  Option<CheckerDescription>  $checker  none for a plugin that checks nothing
     * @param  Option<DashboardDescription>  $dashboard  none for a plugin that shows none
     * @param  list<PluginProfileDescription>  $profiles
     */
    private function __construct(
        #[RawData('the manifest as the plugin wrote it')]
        public array $fields,
        public string $key,
        public string $name,
        public string $version,
        public int $manifestVersion,
        public int $protocolVersion,
        public array $permissions,
        public array $files,
        public array $checks,
        public array $settings,
        public array $tools,
        public array $profiles,
        public Option $checker = new None(),
        public Option $dashboard = new None(),
    ) {}

    /**
     * The manifest of a package, from its JSON: refused with a field or permission the journal does not know, without a
     * key of the right shape or a version, and with a file that is unsafe or named twice.
     */
    public static function fromJson(string $json): self
    {
        $fields = json_decode($json, true);
        $declared = is_array($fields) ? $fields : [];
        $manifest = self::of($declared);

        $manifest->assertFields();
        $manifest->assertFiles();
        $manifest->assertImage();
        $manifest->assertTools();
        $manifest->assertDashboard();
        $manifest->assertProfiles();

        return $manifest;
    }

    /**
     * The manifest from its fields; refused for a checker, a check, a setting, a tool or a dashboard of an unknown
     * shape.
     *
     * @param  array<array-key, mixed>  $manifest
     * @return self
     */
    public static function of(array $manifest): self
    {
        $files = self::textsOf($manifest['files'] ?? []);
        $checks = [];
        $settings = [];

        foreach ((array) ($manifest['checks'] ?? []) as $check) {
            [$id, $paths] = self::checkOf($check);

            $checks[$id] = $paths;
        }

        foreach ((array) ($manifest['settings'] ?? []) as $key => $declaration) {
            $settings[(string) $key] = PluginSettingField::declared((string) $key, $declaration);
        }

        $key = self::textOf($manifest['key'] ?? null);

        $tools = array_map(
            PluginToolDescription::declared(?, $key),
            array_values((array) ($manifest['tools'] ?? [])),
        );

        $checker = Option::fromArraysValue($manifest, 'checker')
            ->map(CheckerDescription::declared(?, $files));

        $toolIds = array_column($tools, 'id');

        $profiles = array_map(
            static fn (mixed $declared): PluginProfileDescription => PluginProfileDescription::declared(
                $declared,
                $files,
                $toolIds,
            ),
            array_values((array) ($manifest['profiles'] ?? [])),
        );

        if ($checks === []) {
            $checks = self::filesByChecker($checker);
        }

        return new self(
            fields: $manifest,
            key: $key,
            name: self::nameIn($manifest),
            version: self::textOf($manifest['version'] ?? ''),
            manifestVersion: (int) ($manifest['manifestVersion'] ?? 0),
            protocolVersion: (int) ($manifest['protocolVersion'] ?? 0),
            permissions: self::textsOf($manifest['permissions'] ?? []),
            files: $files,
            checks: $checks,
            settings: $settings,
            tools: $tools,
            checker: $checker,
            dashboard: Option::fromArraysValue($manifest, 'dashboard')->map(DashboardDescription::declared(...)),
            profiles: $profiles,
        );
    }

    /**
     * The files the checker needs by its key, as the one check of a release that lists none.
     *
     * @param  Option<CheckerDescription>  $checker
     * @return array<string, list<string>>
     */
    private static function filesByChecker(Option $checker = new None()): array
    {
        return $checker
            ->map(static fn (CheckerDescription $description): array => [$description->key => $description->files])
            ->getOrElse([]);
    }

    /**
     * The name a manifest gives its plugin, cut to a short line of text, or else its key. A list of plugins reads only
     * this of each.
     *
     * @param  array<array-key, mixed>  $manifest
     * @return string
     */
    public static function nameIn(array $manifest): string
    {
        $name = Str::squish(self::textOf($manifest['name'] ?? ''));

        if ($name === '') {
            return Str::limit(self::textOf($manifest['key'] ?? ''), self::NAME_LIMIT);
        }

        return Str::limit($name, self::NAME_LIMIT);
    }

    /**
     * Whether the value has the shape of a plugin's or a checker's key.
     */
    public static function isKey(mixed $value): bool
    {
        return is_string($value) && preg_match(self::KEY_PATTERN, $value) === 1;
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
        return $this->filesOfChecker()->narrowedTo($this->checks[$checkId] ?? $this->paths());
    }

    /**
     * The files the plugin reads for any of its checks.
     */
    public function filesToRead(): FilesToCheck
    {
        return $this->filesOfChecker()->narrowedTo($this->paths());
    }

    /**
     * The files the checker needs, whatever the check.
     */
    private function filesOfChecker(): FilesToCheck
    {
        $needed = $this->checker->map(static fn (CheckerDescription $checker): array => $checker->files);

        return FilesToCheck::every()->narrowedTo($needed->getOrElse([]));
    }

    /**
     * The words on the button that starts a check; none when the plugin names none.
     *
     * @return Option<string>
     */
    public function checkLabel(): Option
    {
        return $this->checker->flatMap(static fn (CheckerDescription $checker): Option => $checker->label);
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
     * The words of the command that finds the folders of a project; none when the plugin cannot look for them.
     *
     * @return Option<non-empty-list<string>>
     */
    public function folderSearch(): Option
    {
        return $this->checker->flatMap(static fn (CheckerDescription $checker): Option => $checker->folderSearch);
    }

    /**
     * The words of the command that finds the folders of a project for a search that starts this way: one a user starts looks
     * anew, when the plugin has a command for that.
     *
     * @param  CheckTrigger  $trigger
     * @return Option<non-empty-list<string>>
     */
    public function folderSearchFor(CheckTrigger $trigger): Option
    {
        return $this->checker
            ->filter(static fn (): bool => $trigger->is(CheckTrigger::Manual))
            ->flatMap(static fn (CheckerDescription $checker): Option => $checker->newFolderSearch)
            ->orElse($this->folderSearch());
    }

    /**
     * The words on the button that has the plugin look for the folders; none when it names none.
     *
     * @return Option<string>
     */
    public function folderSearchLabel(): Option
    {
        return $this->checker->flatMap(static fn (CheckerDescription $checker): Option => $checker->folderSearchLabel);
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
            && array_is_list($paths) && array_all($paths, PackagePath::isPattern(...));

        if (! $isDeclared) {
            throw PluginRefused::invalidCheck();
        }

        return [$id, $paths];
    }

    /**
     * Refuses a field or a permission the journal does not know, and a manifest without a key or a version.
     */
    private function assertFields(): void
    {
        foreach (array_diff(array_keys($this->fields), self::KNOWN_FIELDS) as $field) {
            throw PluginRefused::unknownField((string) $field);
        }

        if (! self::isKey($this->key) || $this->version === '') {
            throw PluginRefused::invalidManifest();
        }

        foreach ((array) ($this->fields['permissions'] ?? []) as $permission) {
            if (! in_array($permission, self::KNOWN_PERMISSIONS, true)) {
                throw PluginRefused::unknownPermission(self::textOf($permission));
            }
        }
    }

    /**
     * The image its scanner runs in with the command; none without one.
     *
     * @return Option<CheckImage>
     */
    public function checkImage(): Option
    {
        return $this->checker->flatMap(static fn (CheckerDescription $checker): Option => $checker->checkImage);
    }

    /**
     * Whether it has a scanner but brings no image for it, as a release made before plugins brought their own.
     */
    public function needsUpdate(): bool
    {
        return $this->checker->isDefined() && $this->checkImage()->isEmpty();
    }

    /**
     * The name of the image the plugin brings to scan with; none without one.
     *
     * @return Option<string>
     */
    public function checkImageName(): Option
    {
        return $this->checkImage()->map(static fn (CheckImage $checkImage): string => $checkImage->image);
    }

    /**
     * Refuses an image without its permission, so the owner always sees it, and that permission without an image.
     */
    private function assertImage(): void
    {
        $isAllowed = in_array(self::IMAGE_PERMISSION, $this->permissions, true);

        if ($isAllowed !== $this->checkImageName()->isDefined()) {
            throw PluginRefused::invalidImage();
        }
    }

    /**
     * Refuses tools of a manifest in the older format or without the permission, too many of them, two of one name, and
     * one that runs as a check of a plugin without a checker.
     */
    private function assertTools(): void
    {
        if ($this->manifestVersion > self::TOOLS_VERSION) {
            throw PluginRefused::newerManifest();
        }

        if ($this->tools === []) {
            return;
        }

        $names = array_column($this->tools, 'name');

        foreach ($this->tools as $position => $tool) {
            if ($tool->filesField->isDefined() && $this->checkImage()->isDefined()) {
                throw PluginRefused::filesNeedOurImage($tool->id);
            }

            $isFirst = array_search($tool->name, $names, true) === $position;

            if (! $this->allowsTools() || ! $this->isRunnable($tool) || ! $isFirst) {
                throw PluginRefused::invalidTool($tool->id);
            }
        }
    }

    /**
     * Refuses a dashboard of a manifest in the older format or without the permission. One that reads the project needs
     * the permission for that too, and a checker: it reads the copy a check made.
     */
    private function assertDashboard(): void
    {
        foreach ($this->dashboard as $dashboard) {
            if (! $this->allowsDashboard($dashboard)) {
                throw PluginRefused::invalidDashboard();
            }
        }
    }

    /**
     * Whether the format, the permissions and the checker of the manifest let it add the dashboard.
     */
    private function allowsDashboard(DashboardDescription $dashboard): bool
    {
        $readsProject = $dashboard->readsProject();
        $needed = [self::DASHBOARD_PERMISSION];

        if ($readsProject) {
            $needed[] = self::READ_PERMISSION;
        }

        return $this->manifestVersion === self::TOOLS_VERSION
            && array_diff($needed, $this->permissions) === []
            && ($this->checker->isDefined() || ! $readsProject);
    }

    /**
     * Whether the format and the permissions of the manifest let it add tools, and as many as it does.
     */
    private function allowsTools(): bool
    {
        return $this->manifestVersion === self::TOOLS_VERSION
            && in_array(self::TOOLS_PERMISSION, $this->permissions, true)
            && count($this->tools) <= self::TOOLS_LIMIT;
    }

    /**
     * Refuses profiles the release does not ask to bring, too many of them and a key named twice.
     */
    private function assertProfiles(): void
    {
        if ($this->profiles === []) {
            return;
        }

        $keys = array_column($this->profiles, 'key');

        if (! $this->allowsProfiles($keys)) {
            throw PluginRefused::invalidProfile($keys[0]);
        }
    }

    /**
     * Whether the manifest asks to bring profiles, as many as it may and each by its own key.
     *
     * @param  list<string>  $keys
     * @return bool
     */
    private function allowsProfiles(array $keys): bool
    {
        return in_array(self::PROFILES_PERMISSION, $this->permissions, true)
            && count($keys) <= self::PROFILES_LIMIT
            && count(array_unique($keys)) === count($keys);
    }

    /**
     * Whether something can run the tool: one that runs as a process needs the checker of the plugin.
     */
    private function isRunnable(PluginToolDescription $tool): bool
    {
        if ($tool->filesField->isDefined() && ! in_array(self::NAMED_PERMISSION, $this->permissions, true)) {
            return false;
        }

        $readsProject = $tool->takes(PluginToolDescription::COPY) || $tool->takes(PluginToolDescription::REPORT);

        if ($readsProject && ! in_array(self::READ_PERMISSION, $this->permissions, true)) {
            return false;
        }

        return $tool->runs->is(PluginToolRun::Now) || $this->checker->isDefined();
    }

    /**
     * Refuses too many files, and a file that is unsafe or named twice, also when only the case differs.
     */
    private function assertFiles(): void
    {
        if (count($this->files) > self::FILES_LIMIT) {
            throw PluginRefused::tooLarge();
        }

        $seen = [];

        foreach ($this->files as $path) {
            if (! PackagePath::isSafe($path)) {
                throw PluginRefused::unsafePath($path);
            }

            if (isset($seen[strtolower($path)])) {
                throw PluginRefused::duplicateFile($path);
            }

            $seen[strtolower($path)] = true;
        }
    }

    /**
     * The text, or none for a value of another type.
     */
    private static function textOf(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return '';
    }

    /**
     * The texts of a list, without values of another type.
     *
     * @param  mixed  $values
     * @return list<string>
     */
    private static function textsOf(mixed $values): array
    {
        return array_values(array_filter((array) $values, is_string(...)));
    }

    /**
     * Whether the path is a skill of the package.
     */
    private static function isSkill(string $path): bool
    {
        return str_starts_with($path, 'skills/');
    }
}
