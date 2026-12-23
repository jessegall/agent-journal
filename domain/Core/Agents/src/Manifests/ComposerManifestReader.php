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

        return array_map(static fn (string $name): string => "composer {$name}", $names);
    }
}
