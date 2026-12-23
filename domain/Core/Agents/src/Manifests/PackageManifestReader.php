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
     * The package manager of a project that asks for none.
     */
    private const string DEFAULT_MANAGER = 'npm';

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
        $manager = $manifest->managerName()->getOrElse(self::DEFAULT_MANAGER);

        return array_map(static fn (string $name): string => "{$manager} run {$name}", $manifest->names());
    }
}
