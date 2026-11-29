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
    public const string CONNECT = 'connect';

    /**
     * @param  array<string, string>  $permissions
     * @param  list<string>  $capabilities
     * @param  list<string>  $abilities  what each capability lets the journal do, in plain words
     * @param  list<string>  $actions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $defaultBase,
        public readonly bool $supportsSelfHosting,
        public readonly array $permissions,
        public readonly array $capabilities,
        public readonly array $abilities,
        public readonly bool $isRegistrationReady,
        public readonly bool $isCallbackReady,
        public readonly bool $isRoundTripRecorded,
        public readonly array $actions,
    ) {}

    /**
     * The card of a module for its owner: Connect is offered only once the callback is ready, the provider's real
     * round trip is recorded, and the module's code needs no approval.
     */
    public static function forOwner(
        IntegrationModule $module,
        bool $isRegistrationReady,
        bool $isCallbackReady,
        bool $isRoundTripRecorded,
    ): self {
        $definition = $module->definition;
        $canConnect = $isCallbackReady && $isRoundTripRecorded && ! $module->isAwaitingApproval();
        $abilities = array_map(
            fn (string $capability) => (string) __("integrations.abilities.{$capability}"),
            $definition->capabilities,
        );

        return new self(
            $definition->key,
            $definition->label,
            $definition->addresses->defaultRoot(),
            $definition->addresses->supportsSelfHosting(),
            $definition->auth->permissions,
            $definition->capabilities,
            $abilities,
            $isRegistrationReady,
            $isCallbackReady,
            $isRoundTripRecorded,
            $canConnect ? [self::CONNECT] : [],
        );
    }
}
