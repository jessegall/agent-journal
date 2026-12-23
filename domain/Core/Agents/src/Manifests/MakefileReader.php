<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Manifests;

use Domain\Core\Agents\Contracts\ManifestReader;
use Override;

/**
 * The targets of a Makefile, without the special ones, patterns and files.
 */
final readonly class MakefileReader implements ManifestReader
{
    /**
     * The start of a rule, with its targets; an assignment such as NAME := value is none.
     */
    private const string RULE = '/^([A-Za-z][\w -]*?)\s*::?(?![:=])/m';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileName(): string
    {
        return 'Makefile';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsIn(string $text): array
    {
        preg_match_all(self::RULE, $text, $matches);

        $words = implode(' ', $matches[1]);
        $names = explode(' ', $words);
        $targets = array_filter($names, static fn (string $name): bool => strlen($name) > 0);
        $unique = array_unique($targets);
        $commands = array_map(static fn (string $name): string => implode(' ', ['make', $name]), $unique);

        return array_values($commands);
    }
}
