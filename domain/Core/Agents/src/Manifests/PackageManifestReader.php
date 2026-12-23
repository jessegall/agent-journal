<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Domain\Core\Agents\Manifests\Dto\ScriptsManifest;
use Override;

/**
 * The scripts of a JavaScript project, run by the package manager it asks for.
 */
final readonly class PackageManifestReader implements ManifestReader
{
    /**
     * The default runner for package scripts.
     */
    private const string DEFAULT_PACKAGE_RUNNER = 'npm';

    /**
     * Package managers that can run scripts declared in this manifest.
     */
    private const array PACKAGE_RUNNERS = ['npm', 'pnpm', 'yarn', 'bun'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'package.json';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        $manifest = ScriptsManifest::read($text);
        $runner = $manifest->runnerName()
            ->filter(in_array(?, self::PACKAGE_RUNNERS, true))
            ->getOrElse(self::DEFAULT_PACKAGE_RUNNER);
        $names = $manifest->names();
        $commands = [];

        foreach ($names as $name) {
            if ($name !== 'prepare' && ! self::isHookFor($name, $names)) {
                $commands[] = implode(' ', [$runner, 'run', $name]);
            }
        }

        return $commands;
    }

    /**
     * Whether the name adds a lifecycle prefix to another declared script.
     *
     * @param  string  $name
     * @param  list<string>  $names
     * @return bool
     */
    private static function isHookFor(string $name, array $names): bool
    {
        if (preg_match('/^(?:pre|post)(.+)$/D', $name, $matches) !== 1) {
            return false;
        }

        return in_array($matches[1], $names, true);
    }
}
