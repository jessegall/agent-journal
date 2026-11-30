<?php

declare(strict_types=1);

namespace App\Support\Types;

use App\Support\ClientDeclarations;

/**
 * The Data types the generated page props file exports beside the section results: each section's reader Data, by
 * its owner.
 */
final readonly class PagePropTypes
{
    public function __construct(
        private ClientDeclarations $declarations,
        private TypeOwners $owners,
    ) {}

    /**
     * The Data types to import, by owner.
     *
     * @return array<string, list<string>>
     */
    public function imports(): array
    {
        $imports = [];

        $types = [];

        foreach ($this->declarations->sections() as $section) {
            $types[] = $section->resolver->dataClass;
        }

        foreach ($types as $type) {
            $owner = $this->owners->ownerOf($type);

            $imports[$owner][] = $this->dataName($type);
        }

        ksort($imports);

        return array_map(fn (array $names) => array_values(array_unique($names)), $imports);
    }

    /**
     * @param  class-string  $class
     */
    private function dataName(string $class): string
    {
        return TypeOwners::symbolOf($class);
    }
}
