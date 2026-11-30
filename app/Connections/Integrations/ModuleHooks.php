<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\Payloads\HostContainerRunsPayload;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationHookRun;
use App\Models\Projects\Host;
use App\Values\HostInstructionSource;

/**
 * Runs the approved hooks a module declares for an account fact once the fact is committed: each once per account and
 * generation, on the journal's own host, through the isolated script runner; a run that cannot start is kept as
 * refused with its reason, and nothing runs twice.
 */
final readonly class ModuleHooks
{
    public const string CONNECTED = 'account.connected';

    public function __construct(
        private IntegrationRegistry $registry,
        private ModuleScripts $scripts,
        private HostInstructions $instructions,
    ) {}

    public function afterConnected(IntegrationAccount $account): void
    {
        $application = IntegrationApplication::query()->findOrFail($account->application_id);
        $module = $this->registry->get($application->provider);

        foreach ($module->definition->hooks as $hook) {
            if ($hook->event !== self::CONNECTED) {
                continue;
            }

            $parts = [
                $module->key(),
                $hook->script,
                $account->id,
                $account->generation,
            ];

            $key = hash('sha256', implode("\n", $parts));

            foreach (IntegrationHookRun::create($key, $module->key(), $hook->script, $account->id) as $run) {
                $this->send($run, $account, $application);
            }
        }
    }

    private function send(
        IntegrationHookRun $run,
        IntegrationAccount $account,
        IntegrationApplication $application,
    ): void {
        try {
            $payload = $this->scripts->runOf($run->module, $run->script, [
                'event' => self::CONNECTED,
                'account' => $account->id,
                'instance' => $application->canonical_base,
            ]);

            $host = Host::findImportHost()->getOrThrow(
                IntegrationRefused::field($run->module, '/hooks', 'no journal host is serving'),
            );
        } catch (IntegrationRefused $refusal) {
            $run->refuse($refusal->getMessage());

            return;
        }

        $this->instructions->runContainers(
            $host->id,
            HostInstructionSource::keyed("module-hook:{$run->id}"),
            HostContainerRunsPayload::from(['runs' => [$payload]]),
        );

        $run->markSent();
    }
}
