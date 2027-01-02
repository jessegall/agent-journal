<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use ArrayIterator;
use Symfony\Component\Finder\Iterator\ExcludeDirectoryFilterIterator;
use Symfony\Component\Finder\Iterator\FilenameFilterIterator;
use Symfony\Component\Finder\Iterator\PathFilterIterator;
use Symfony\Component\Finder\SplFileInfo;
use Tests\Architecture\Support\ShippedMigrationList;

/**
 * The CI formatter commands restricted to existing files named by the affected check.
 */
final class FormattingChecks
{
    /**
     * The applicable formatter commands, with one invocation per formatter.
     *
     * @param  list<string>  $files
     * @return array<string, list<string>>
     */
    public static function commandsFor(array $files, string $root): array
    {
        $present = array_filter($files, static fn (string $file): bool => is_file("{$root}/{$file}"));
        $php = self::phpFiles($present, $root);
        $screenPaths = '~^(resources/js|domain/(Core/)?[^/]+/resources/js)/.+\.(ts|vue)$|\.ya?ml$~';
        $frontend = array_values(preg_grep($screenPaths, $present));
        $rust = array_values(preg_grep('~^rust/.+\.rs$~', $present));
        $commands = [];

        if ($php !== []) {
            $commands['PHP formatting'] = ['php', 'vendor/bin/pint', '--test', '--format=agent', '--', ...$php];
        }

        if ($frontend !== []) {
            $commands['frontend and YAML formatting'] = [
                'node', 'node_modules/prettier/bin/prettier.cjs', '--check', '--', ...$frontend,
            ];
        }

        if ($rust !== []) {
            $commands['Rust formatting'] = [
                'rustfmt', '--edition=2024', '--config=skip_children=true', '--check', ...$rust,
            ];
        }

        return $commands;
    }

    /**
     * The PHP paths Pint would discover, since its explicit path mode bypasses the configured exclusions.
     *
     * @param  array<int, string>  $files
     * @return list<string>
     */
    private static function phpFiles(array $files, string $root): array
    {
        $paths = [];
        $list = file_get_contents($root.'/'.ShippedMigrationList::PATH);
        $shipped = ShippedMigrationList::fromText($list);

        foreach ($files as $file) {
            $path = "{$root}/{$file}";

            if (str_ends_with($file, '.php') && preg_match('~(?:^|/)\.~', $file) !== 1 && ! $shipped->matchesFile($path)) {
                $paths[] = new SplFileInfo($path, dirname($file), $file);
            }
        }

        if ($paths === []) {
            return [];
        }

        $settings = file_get_contents("{$root}/pint.json");
        $configuration = json_decode($settings, true, flags: JSON_THROW_ON_ERROR);
        $files = new ArrayIterator($paths);
        // Pint's finder rules also apply when the affected check gives it explicit paths.
        $excludedDirectories = ['bootstrap/cache', 'build', 'node_modules', 'storage', 'vendor'];
        $excludedNames = ['*.blade.php', '_ide_helper_actions.php', '_ide_helper_models.php', '_ide_helper.php'];
        $excludedDirectories = [...$excludedDirectories, ...$configuration['exclude'] ?? []];
        $excludedNames = [...$excludedNames, ...$configuration['notName'] ?? []];
        $directories = new ExcludeDirectoryFilterIterator($files, $excludedDirectories);
        $names = new FilenameFilterIterator($directories, [], $excludedNames);
        $paths = new PathFilterIterator($names, [], $configuration['notPath'] ?? []);
        $selected = [];

        foreach ($paths as $path) {
            $selected[] = $path->getRelativePathname();
        }

        return $selected;
    }
}
