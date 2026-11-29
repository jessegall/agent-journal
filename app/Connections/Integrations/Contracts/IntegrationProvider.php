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
    public function register(IntegrationDefinition $definition, ModuleBindings $bindings): void;
}
