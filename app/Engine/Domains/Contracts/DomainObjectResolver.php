<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use Closure;

/**
 * Makes the classes the running domains give for a contract, such as their image sources or reader extensions.
 */
interface DomainObjectResolver
{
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
    public function objectsOf(string $contract, Closure $classesOf): array;
}
