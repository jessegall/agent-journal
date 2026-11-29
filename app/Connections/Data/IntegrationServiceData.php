<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Connections\Integrations\IntegrationModule;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service card of the Integrations page, from its module's manifest: its name, its hosted address and whether it
 * also connects to a self-hosted installation, the permissions and capabilities it asks for, whether its application
 * registration and the fixed callback are ready, and the actions the server allows on it now.
 */
#[TypeScript]
final class IntegrationServiceData extends Data
{
    /**
     * @param  array<string, string>  $permissions
     * @param  list<string>  $capabilities
     * @param  list<string>  $actions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $defaultBase,
        public readonly bool $supportsSelfHosting,
        public readonly array $permissions,
        public readonly array $capabilities,
        public readonly bool $isRegistrationReady,
        public readonly bool $isCallbackReady,
        public readonly array $actions,
    ) {}

    /**
     * The card of a module before connections exist: nothing is ready and no action is offered.
     */
    public static function fromModule(IntegrationModule $module): self
    {
        $definition = $module->definition;

        return new self(
            $definition->key,
            $definition->label,
            $definition->addresses->defaultBase->root,
            $definition->addresses->supportsSelfHosting(),
            $definition->auth->permissions,
            $definition->capabilities,
            false,
            false,
            [],
        );
    }
}
