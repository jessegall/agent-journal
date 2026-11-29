<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

/**
 * One loaded module: its checked definition and what its provider registered. A module with a provider of its own
 * registers nothing until its code is approved, so it never runs code the operator has not seen.
 */
final readonly class IntegrationModule
{
    public function __construct(public IntegrationDefinition $definition, public ModuleBindings $bindings) {}

    public function key(): string
    {
        return $this->definition->key;
    }

    public function isAwaitingApproval(): bool
    {
        return ! $this->definition->isDataOnly();
    }
}
