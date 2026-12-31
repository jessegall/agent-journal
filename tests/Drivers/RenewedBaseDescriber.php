<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Sessions\Dto\ImageDefinition;
use Override;

/**
 * Describes the images as a release with a newer base would: other keys, the same contract and driver version.
 */
final readonly class RenewedBaseDescriber implements ProviderImageDescriber
{
    public function __construct(private ProviderImageDescriber $describer) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function definition(AccountProvider $provider): ImageDefinition
    {
        $definition = $this->describer->definition($provider);
        $key = hash('sha256', "renewed {$definition->key}");

        return ImageDefinition::of($key, $definition->name, '/', [], $definition->recipe);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function versionOf(AccountProvider $provider): string
    {
        return $this->describer->versionOf($provider);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function contractOf(AccountProvider $provider): string
    {
        return $this->describer->contractOf($provider);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AccountProvider $provider, ImageDefinition $definition): void
    {
        $this->describer->prepare($provider, $definition);
    }
}
