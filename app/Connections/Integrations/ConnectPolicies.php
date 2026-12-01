<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Models\Connections\IntegrationApplication;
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
        $addresses = $definition->addressesAt($base);

        return IntegrationPolicy::of($definition, $addresses, $clientId, $callback, $this->digestsOf($module));
    }

    /**
     * The policy a registered application stands under now, for its own authorization return.
     */
    public function currentPolicyOf(IntegrationApplication $application): IntegrationPolicy
    {
        // An application of the GitHub CLI has no authorization return.
        if ($application->isFromGithubCli()) {
            return $this->policyOf($application, '');
        }

        $origin = CallbackAddress::at($application->callback_origin);
        $callback = $origin->returnFor($application->provider, 'authorization');

        return $this->policyOf($application, $callback);
    }

    /**
     * The policy of an application's own instance and client, for a return to the given callback.
     */
    public function policyOf(IntegrationApplication $application, string $callback): IntegrationPolicy
    {
        $base = InstanceBase::fromHttps($application->canonical_base);

        return $this->policyFor($application->provider, $base, (string) $application->oauth_client_id, $callback);
    }

    private function digestsOf(string $module): ModuleDigests
    {
        $installed = $this->installer->index()[$module] ?? null;

        if ($installed !== null) {
            return $installed->digests;
        }

        $folder = FilePath::in(Place::Project, ModuleLoader::SHIPPED_ROOT."/{$module}");

        return ModuleSnapshot::of($this->files, $folder)->digests;
    }
}
