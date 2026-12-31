<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Container\Attributes\Scoped;

/**
 * The names of the extensions whose domains run.
 */
#[Scoped]
final readonly class ExtensionNameReader
{
    public function __construct(private DomainRegistry $registry) {}

    /**
     * The names, each once.
     *
     * @return list<string>
     */
    public function running(): array
    {
        $names = array_map(
            static fn (object $domain): string => DomainFolder::extensionNameOf($domain::class),
            $this->registry->domains(),
        );

        return array_values(array_unique($names));
    }
}
