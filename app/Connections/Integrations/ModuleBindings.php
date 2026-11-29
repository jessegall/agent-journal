<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\ActionDeclaration;
use App\Connections\Integrations\Declarations\BindingDeclaration;
use App\Connections\Integrations\Declarations\HandlerDeclaration;
use App\Connections\Integrations\Declarations\HookDeclaration;
use App\Connections\Integrations\Declarations\ScriptDeclaration;

/**
 * What one module's provider registered: its declarative actions and value bindings, which run as data, and its PHP
 * handlers, hooks and scripts, which stay inert until their code is approved.
 */
final class ModuleBindings
{
    /**
     * @var array<string, ActionDeclaration>
     */
    private array $actions = [];

    /**
     * @var array<string, BindingDeclaration>
     */
    private array $values = [];

    /**
     * @var list<HandlerDeclaration|HookDeclaration|ScriptDeclaration>
     */
    private array $awaitingApproval = [];

    public function registerAction(ActionDeclaration $action): void
    {
        foreach ($this->awaitingApproval as $declaration) {
            if ($declaration instanceof HandlerDeclaration && $declaration->key === $action->key) {
                throw IntegrationRefused::field($action->key, '/actions', 'the operation already has a handler');
            }
        }

        $this->actions[$action->key] = $action;
    }

    public function registerJson(BindingDeclaration $binding): void
    {
        $this->values[$binding->key] = $binding;
    }

    public function registerHandler(HandlerDeclaration $handler): void
    {
        if (array_key_exists($handler->key, $this->actions)) {
            throw IntegrationRefused::field($handler->key, '/handlers', 'the operation is already a declared action');
        }

        $this->awaitingApproval[] = $handler;
    }

    public function registerHook(HookDeclaration $hook): void
    {
        $this->awaitingApproval[] = $hook;
    }

    public function registerScript(ScriptDeclaration $script): void
    {
        $this->awaitingApproval[] = $script;
    }

    /**
     * @return array<string, ActionDeclaration>
     */
    public function actions(): array
    {
        return $this->actions;
    }

    /**
     * @return array<string, BindingDeclaration>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * The module's code-backed declarations, none of which runs until its code is approved.
     *
     * @return list<HandlerDeclaration|HookDeclaration|ScriptDeclaration>
     */
    public function awaitingApproval(): array
    {
        return $this->awaitingApproval;
    }
}
