<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Contracts\IntegrationProvider as IntegrationProviderContract;

/**
 * The shared provider of every module that fits the journal's profiles: it registers the module's actions, value
 * bindings, handlers, hooks and scripts as declared. A module's own provider may extend it.
 */
class IntegrationProvider implements IntegrationProviderContract
{
    public function register(IntegrationDefinition $definition, ModuleBindings $bindings): void
    {
        foreach ($definition->actions as $action) {
            $bindings->registerAction($action);
        }

        foreach ($definition->bindings as $binding) {
            $bindings->registerJson($binding);
        }

        foreach ($definition->handlers as $handler) {
            $bindings->registerHandler($handler);
        }

        foreach ($definition->hooks as $hook) {
            $bindings->registerHook($hook);
        }

        foreach ($definition->scripts as $script) {
            $bindings->registerScript($script);
        }
    }
}
