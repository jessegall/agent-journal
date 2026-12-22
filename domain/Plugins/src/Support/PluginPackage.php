<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Filesystem\Filesystem;

/**
 * The files of a plugin as its manifest names them in a folder: checked to be whole and safe before the journal stages
 * them, and pinned by one digest over the exact copy.
 */
final readonly class PluginPackage
{
    /**
     * The permissions a release may ask for in the first release of plugins.
     */
    public const array KNOWN_PERMISSIONS = ['project.read', 'checks.run', 'skills.publish'];

    /**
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
        return (string) ($this->manifest['key'] ?? '');
    }

    /**
     * The version of the release, as its manifest names it.
     */
    public function version(): string
    {
        return (string) ($this->manifest['version'] ?? '');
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
     * The package in the folder after its manifest is checked: every file named is there, inside the folder, once even
     * without regard to case, and every permission is known.
     */
    public static function of(string $folder, Filesystem $disk): self
    {
        $manifest = json_decode((string) $disk->get("{$folder}/manifest.json"), true);
        $manifest = is_array($manifest) ? $manifest : [];
        $files = array_values(array_filter((array) ($manifest['files'] ?? []), is_string(...)));
        $permissions = array_values((array) ($manifest['permissions'] ?? []));

        $seen = [];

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
        }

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
        $parts = ['manifest.json' => hash_file('sha256', "{$this->folder}/manifest.json")];

        foreach ($this->files as $path) {
            $parts[$path] = hash_file('sha256', "{$this->folder}/{$path}");
        }

        ksort($parts);

        return 'sha256:'.hash('sha256', (string) json_encode($parts));
    }

    /**
     * Whether the path stays inside the folder: relative, without a step up and without a hidden or empty part.
     */
    private static function isSafe(string $path): bool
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
}
