<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * The files of a plugin as its manifest names them in a folder: checked to be whole, safe and small enough before the
 * journal stages them, and pinned by one digest over the exact copy.
 */
final readonly class PluginPackage
{
    /**
     * The permissions a release may ask for.
     */
    public const array KNOWN_PERMISSIONS = ['project.read', 'checks.run', 'skills.publish'];

    /**
     * The fields a manifest may hold; any other is refused.
     */
    public const array KNOWN_FIELDS = [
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
    ];

    /**
     * The most files a package may name.
     */
    public const int FILES_LIMIT = 200;

    /**
     * The most bytes one file of a package may have.
     */
    public const int FILE_BYTES_LIMIT = 262_144;

    /**
     * The most bytes all files of a package may have together.
     */
    public const int TOTAL_BYTES_LIMIT = 1_048_576;

    /**
     * The most characters of a plugin's name that are shown.
     */
    private const int NAME_LIMIT = 80;

    /**
     * The name the manifest has in every package.
     */
    public const string MANIFEST = 'manifest.json';

    /**
     * The shape of the key of a plugin, which also names its folders, and of a checker.
     */
    private const string KEY_PATTERN = '/^[a-z0-9][a-z0-9-]{0,119}$/';

    /**
     * @param  string  $folder
     * @param  list<string>  $files  the paths the manifest names, relative to the folder
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $manifest  the manifest as written
     */
    private function __construct(
        public string $folder,
        public array $files,
        public array $permissions,
        public array $manifest,
    ) {}

    /**
     * The stable key of the plugin, as its manifest names it.
     */
    public function key(): string
    {
        return (string) $this->manifest['key'];
    }

    /**
     * The name of the plugin, as its manifest gives it.
     */
    public function name(): string
    {
        return self::nameIn($this->manifest);
    }

    /**
     * The name a manifest gives its plugin, cut to a short line of text, or else its key.
     *
     * @param  array<array-key, mixed>  $manifest
     * @return string
     */
    public static function nameIn(array $manifest): string
    {
        $key = (string) ($manifest['key'] ?? '');
        $name = is_string($manifest['name'] ?? null) ? Str::squish($manifest['name']) : '';

        return Str::limit($name === '' ? $key : $name, self::NAME_LIMIT);
    }

    /**
     * The version of the release, as its manifest names it.
     */
    public function version(): string
    {
        return (string) $this->manifest['version'];
    }

    /**
     * The version of the manifest's own format.
     */
    public function manifestVersion(): int
    {
        return (int) ($this->manifest['manifestVersion'] ?? 0);
    }

    /**
     * The version of the protocol the plugin speaks with the journal.
     */
    public function protocolVersion(): int
    {
        return (int) ($this->manifest['protocolVersion'] ?? 0);
    }

    /**
     * The package in the folder after its manifest is checked: it names a key and a version and no unknown field,
     * every file named is there, inside the folder, once even without regard to case, within the limits, every
     * permission is known, and its checker, checks and settings have a known shape.
     */
    public static function of(string $folder, Filesystem $disk): self
    {
        $manifest = json_decode((string) $disk->get("{$folder}/".self::MANIFEST), true);
        $manifest = is_array($manifest) ? $manifest : [];
        $files = array_values(array_filter((array) ($manifest['files'] ?? []), is_string(...)));
        $permissions = array_values((array) ($manifest['permissions'] ?? []));

        self::assertManifest($manifest);
        self::assertFiles($folder, $files, $disk);

        PluginManifest::of($manifest);

        foreach ($permissions as $permission) {
            if (! in_array($permission, self::KNOWN_PERMISSIONS, true)) {
                throw PluginRefused::unknownPermission((string) $permission);
            }
        }

        return new self($folder, $files, $permissions, $manifest);
    }

    /**
     * One digest over the manifest and every file it names, in a fixed order, so another copy has another digest.
     */
    public function digest(Filesystem $disk): string
    {
        $parts = [self::MANIFEST => $disk->hash("{$this->folder}/".self::MANIFEST, 'sha256')];

        foreach ($this->files as $path) {
            $parts[$path] = $disk->hash("{$this->folder}/{$path}", 'sha256');
        }

        ksort($parts);

        return 'sha256:'.hash('sha256', (string) json_encode($parts));
    }

    /**
     * Whether the value has the shape of a plugin's or a checker's key.
     */
    public static function isKey(mixed $value): bool
    {
        return is_string($value) && preg_match(self::KEY_PATTERN, $value) === 1;
    }

    /**
     * Whether the path stays inside the folder: relative, without a step up and without a hidden or empty part.
     */
    public static function isSafe(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return false;
        }

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Refuses a manifest without a key of the right shape or a version, or with a field the journal does not know.
     *
     * @param  array<string, mixed>  $manifest
     */
    private static function assertManifest(array $manifest): void
    {
        foreach (array_keys($manifest) as $field) {
            if (! in_array($field, self::KNOWN_FIELDS, true)) {
                throw PluginRefused::unknownField((string) $field);
            }
        }

        $key = $manifest['key'] ?? '';
        $version = $manifest['version'] ?? '';

        if (! self::isKey($key) || ! is_string($version) || $version === '') {
            throw PluginRefused::invalidManifest();
        }
    }

    /**
     * Refuses a file that is unsafe, named twice, missing or too large, and a package with too many files or bytes.
     *
     * @param  string  $folder
     * @param  list<string>  $files
     * @param  Filesystem  $disk
     */
    private static function assertFiles(string $folder, array $files, Filesystem $disk): void
    {
        if (count($files) > self::FILES_LIMIT) {
            throw PluginRefused::tooLarge();
        }

        $seen = [];
        $total = 0;

        foreach ($files as $path) {
            if (! self::isSafe($path)) {
                throw PluginRefused::unsafePath($path);
            }

            $key = strtolower($path);

            if (isset($seen[$key])) {
                throw PluginRefused::duplicateFile($path);
            }

            $seen[$key] = true;

            if (! $disk->isFile("{$folder}/{$path}")) {
                throw PluginRefused::missingFile($path);
            }

            $bytes = $disk->size("{$folder}/{$path}");
            $total += $bytes;

            if ($bytes > self::FILE_BYTES_LIMIT || $total > self::TOTAL_BYTES_LIMIT) {
                throw PluginRefused::tooLarge();
            }
        }
    }
}
