<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;

/**
 * The integration modules this deployment runs, checked together and then fixed: a candidate set in which two modules
 * claim one key is refused whole, so a registry already in use is never replaced by an ambiguous one.
 */
final readonly class IntegrationRegistry
{
    /**
     * @param  array<string, IntegrationModule>  $modulesByKey
     */
    private function __construct(private array $modulesByKey) {}

    /**
     * Builds the runtime of each module through the shared provider; a module with a provider of its own is kept with
     * nothing registered until its code is approved.
     *
     * @param  list<IntegrationDefinition>  $definitions
     */
    public static function of(array $definitions, IntegrationProvider $sharedProvider): self
    {
        $modulesByKey = [];

        foreach ($definitions as $definition) {
            if (array_key_exists($definition->key, $modulesByKey)) {
                throw IntegrationRefused::duplicateKey($definition->key);
            }

            $bindings = new ModuleBindings();

            if ($definition->provider === IntegrationProvider::class) {
                $sharedProvider->register($definition, $bindings);
            }

            $modulesByKey[$definition->key] = new IntegrationModule($definition, $bindings);
        }

        ksort($modulesByKey);

        return new self($modulesByKey);
    }

    /**
     * @return list<IntegrationModule>
     */
    public function all(): array
    {
        return array_values($this->modulesByKey);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->modulesByKey);
    }

    public function get(string $key): IntegrationModule
    {
        return $this->modulesByKey[$key] ?? throw IntegrationRefused::missing($key);
    }
}
