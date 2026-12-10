<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Shell\Dtos\Images\LockFile;
use App\Deprecated\Support\ProjectCode;
use JsonException;
use Spatie\LaravelData\Dto;

/**
 * The versions of the tools a project has installed, by where each is read: 'composer.lock: <package>' and
 * 'package-lock.json: <package>'.
 *
 * @deprecated
 */
final class ToolVersionReader extends Dto
{
    /**
     * @param  array<string, string>  $versions
     */
    public function __construct(private readonly array $versions) {}

    public static function forProject(string $root): self
    {
        $composerVersions = self::composerVersions($root);

        $packageVersions = self::packageVersions($root);

        $versions = $composerVersions + $packageVersions;
        $goModule = self::goModuleOf("{$root}/go.mod");

        if ($goModule !== null) {
            $versions['go.mod: go'] = $goModule;
        }

        return new self($versions);
    }

    /**
     * The Go version a project's go.mod names in its go line; a project with no go.mod names none.
     */
    private static function goModuleOf(string $path): string|null
    {
        $code = ProjectCode::current();
        $relative = $code->projectPathOf($path);

        if ($code->folder($relative)->isEmpty()) {
            return null;
        }

        $hasGoVersion = preg_match('/^go (\d+\.\d+)/m', $code->file($relative), $match) === 1;

        if ($hasGoVersion) {
            return $match[1];
        }

        return null;
    }

    /**
     * A lock file of the project, decoded; a missing or broken one is refused by name.
     *
     * @throws JsonException when the lock file is not JSON
     */
    private static function lockOf(string $path): LockFile
    {
        $code = ProjectCode::current();
        $text = $code->file($code->projectPathOf($path));

        return LockFile::from(json_decode($text, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Whether the project names a version of the tool at all, such as a Go project's go.mod.
     */
    public function names(string $source): bool
    {
        return array_key_exists($source, $this->versions);
    }

    public function hasInstalled(string $source, string $version): bool
    {
        return $this->names($source) && $this->versions[$source] === $version;
    }

    /** @return array<string, string> */
    private static function composerVersions(string $root): array
    {
        $versions = [];
        $composer = self::lockOf("{$root}/composer.lock");

        foreach ([
            ...$composer->packages,
            ...$composer->developmentPackages,
        ] as $package) {
            $versions["composer.lock: {$package->name}"] = ltrim($package->version, 'v');
        }

        return $versions;
    }

    /** @return array<string, string> */
    private static function packageVersions(string $root): array
    {
        $versions = [];

        $packageNameStart = strlen('node_modules/');

        foreach (self::lockOf("{$root}/package-lock.json")->packages as $path => $package) {
            $name = substr((string) $path, $packageNameStart);
            $versions['package-lock.json: '.$name] = $package->version;
        }

        return $versions;
    }
}
