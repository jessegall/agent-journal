<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Closure;
use Illuminate\Contracts\Container\Container;

/**
 * Makes the classes the running domains give for a contract, such as their image sources or reader extensions.
 */
final readonly class DomainObjectResolver
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * One object of each class the running domains that fill the contract give, made by the container; a class
     * marked for an optional domain that is off is left out.
     *
     * @template TContract of object
     * @template TClass of object
     *
     * @param  class-string<TContract>  $contract
     * @param  Closure(TContract): array<array-key, class-string<TClass>>  $classesOf
     * @return list<TClass>
     */
    public function objectsOf(string $contract, Closure $classesOf): array
    {
        $classes = $this->domains->classesOf($contract, $classesOf);

        return array_map($this->container->make(...), $classes);
    }
}
