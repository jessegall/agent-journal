<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * Registers a domain's script keywords under their owner.
 *
 * @deprecated
 */
interface ScriptKeywordRegistry
{
    /**
     * Adds a script keyword the owning domain provides.
     */
    public function registerOwned(string $owner, ScriptKeywordDefinition $keyword): void;
}
