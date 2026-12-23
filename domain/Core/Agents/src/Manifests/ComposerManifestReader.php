<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Domain\Core\Agents\Manifests\Dto\ScriptsManifest;
use Override;

/**
 * The scripts of a PHP project.
 */
final readonly class ComposerManifestReader implements ManifestReader
{
    /**
     * Built-in events that call scripts during installation and autoload generation.
     */
    private const array EVENTS = [
        'pre-install-cmd',
        'post-install-cmd',
        'pre-update-cmd',
        'post-update-cmd',
        'pre-autoload-dump',
        'post-autoload-dump',
        'post-root-package-install',
        'post-create-project-cmd',
        'pre-archive-cmd',
        'post-archive-cmd',
        'pre-command-run',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'composer.json';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        $names = ScriptsManifest::read($text)->names();
        $runnableNames = array_diff($names, self::EVENTS);
        $commands = array_map(static fn (string $name): string => implode(' ', ['composer', $name]), $runnableNames);

        return array_values($commands);
    }
}
