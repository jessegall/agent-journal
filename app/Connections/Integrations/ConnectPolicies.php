<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Values\FilePath;

/**
 * The policy a connection runs under: the module's recipients at the chosen instance, for its OAuth client and the
 * callback, with the digests of the module as it is loaded now (an installed module's receipt, a shipped module's
 * own folder).
 */
final readonly class ConnectPolicies
{
    public function __construct(
        private IntegrationRegistry $registry,
        private ModuleInstaller $installer,
        private Files $files,
    ) {}

    public function policyFor(string $module, InstanceBase $base, string $clientId, string $callback): IntegrationPolicy
    {
        $definition = $this->registry->get($module)->definition;

        return IntegrationPolicy::of($definition, $definition->addressesAt($base), $clientId, $callback, $this->digestsOf($module));
    }

    private function digestsOf(string $module): ModuleDigests
    {
        $installed = $this->installer->index()[$module] ?? null;

        if ($installed !== null) {
            return $installed->digests;
        }

        return ModuleSnapshot::of($this->files, FilePath::in(Place::Project, ModuleLoader::SHIPPED_ROOT."/{$module}"))->digests;
    }
}
