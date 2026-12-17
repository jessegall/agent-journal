<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * The domains that run, as a domain asks them for what they offer it.
 */
interface DomainRegistry
{
    /**
     * The domains that run and offer what the contract names, in the order they start.
     *
     * @template TContract of object
     *
     * @param  class-string<TContract>  $contract
     * @return list<Domain&TContract>
     */
    public function providing(string $contract): array;
}
