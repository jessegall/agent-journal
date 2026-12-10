<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * Registers a domain's script objects under their owner.
 *
 * @deprecated
 */
interface ScriptObjectRegistry
{
    /**
     * @param  class-string  $class
     */
    public function registerOwned(string $owner, string $class): void;
}
