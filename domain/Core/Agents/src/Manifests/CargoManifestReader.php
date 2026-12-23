<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Override;

/**
 * The programs of a Rust project.
 */
final readonly class CargoManifestReader implements ManifestReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'Cargo.toml';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        $names = TomlDocument::read($text)->textsOf('bin', 'name');

        return array_map(static fn (string $name): string => implode(' ', ['cargo', 'run', '--bin', $name]), $names);
    }
}
