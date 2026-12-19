<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Closure;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Makes the classes the running domains give for a contract, such as their image sources or reader extensions.
 */
final readonly class DomainObjectResolver implements Contracts\DomainObjectResolver
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function objectsOf(string $contract, Closure $classesOf): array
    {
        $classes = $this->domains->classesOf($contract, $classesOf);

        return array_map($this->container->make(...), $classes);
    }
}
