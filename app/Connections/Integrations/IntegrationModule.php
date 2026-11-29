<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\ActionDeclaration;
use App\Connections\Integrations\Declarations\ScriptDeclaration;
use App\Connections\Integrations\Enums\RevokeProfile;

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

    /**
     * Whether the module offers the capability an operation asks for.
     */
    public function offers(string $capability): bool
    {
        return in_array($capability, $this->definition->capabilities, true);
    }

    /**
     * The declared action of the operation; an operation the module does not declare is refused.
     */
    public function action(string $operation): ActionDeclaration
    {
        return $this->bindings->actions()[$operation]
            ?? throw IntegrationRefused::field($this->key(), '/actions', "it declares no operation {$operation}");
    }

    /**
     * The fixed Git user name the module's Git host takes with an account token; a module without Git reads none.
     */
    public function gitUsername(): string
    {
        $git = $this->definition->git
            ?? throw IntegrationRefused::field($this->key(), '/git', 'it declares no Git access');

        return $git->username;
    }

    /**
     * The script the module declares under the key; a script it does not declare is refused.
     */
    public function script(string $key): ScriptDeclaration
    {
        foreach ($this->definition->scripts as $script) {
            if ($script->key === $key) {
                return $script;
            }
        }

        throw IntegrationRefused::field($this->key(), '/scripts', "it declares no script {$key}");
    }

    public function revokeProfile(): RevokeProfile
    {
        return $this->definition->auth->revoke->profile;
    }

    public function isAwaitingApproval(): bool
    {
        return ! $this->definition->isDataOnly();
    }
}
