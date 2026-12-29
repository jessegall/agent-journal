<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Contracts\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A tool run for real on a temporary copy of an extension's folder, as its fixtures are proven.
 */
final class PackageFixtureRun
{
    /**
     * The files of the copy after the tool, the contents of each by its path from the folder.
     *
     * @return array<string, string>
     */
    public static function of(RefactorTool $tool, string $folder, Container $container): array
    {
        $files = new Filesystem();
        $copy = sys_get_temp_dir().'/package-fixture-'.bin2hex(random_bytes(6));

        $files->copyDirectory($folder, $copy);

        try {
            $root = (string) realpath($copy);

            ob_start();

            try {
                $tool->run($tree = CodebaseTree::ofPackage($root), $committer = new Committer(true), $container);
                $committer->writeAll($tree);
            } finally {
                ob_end_clean();
            }

            return self::contentsOf($root);
        } finally {
            $files->deleteDirectory($copy);
        }
    }

    /**
     * The contents of each file under the folder by its path from there, in the order of the paths.
     *
     * @return array<string, string>
     */
    public static function contentsOf(string $folder): array
    {
        $contents = [];

        foreach (DomainFileReader::extensionFiles($folder) as $path) {
            $contents[substr($path, strlen($folder) + 1)] = (string) file_get_contents($path);
        }

        return $contents;
    }
}
