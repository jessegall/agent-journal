<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Override;

/**
 * The recipes of a justfile, without the private ones.
 */
final readonly class JustfileReader implements ManifestReader
{
    /**
     * The start of a recipe: its name, its parameters and a colon that assigns nothing.
     */
    private const string RECIPE = '/^@?([A-Za-z][\w-]*)(?: [^:\n]*)?:(?!=)/m';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'justfile';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        preg_match_all(self::RECIPE, $text, $recipes);

        $names = array_unique($recipes[1]);
        $commands = array_map(static fn (string $name): string => implode(' ', ['just', $name]), $names);

        return array_values($commands);
    }
}
