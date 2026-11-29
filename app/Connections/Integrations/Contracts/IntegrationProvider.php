<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Contracts;

use App\Connections\Integrations\IntegrationDefinition;
use App\Connections\Integrations\ModuleBindings;

/**
 * Builds a module's runtime from its checked definition by registering what the module declares.
 */
interface IntegrationProvider
{
    /**
     * Registers what the module declares, so the journal runs its actions and holds its code until it is approved.
     */
    public function register(IntegrationDefinition $definition, ModuleBindings $bindings): void;
}
