<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\VersionControlFinder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Ends the key of a disconnected account at its service and erases it here, also when the service cannot be reached.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class EndAccountKey implements BusMessage, ShouldQueue
{
    public function __construct(public KeyPermit $permit, public string $secretReference) {}

    /**
     * Ends the key, and erases it whatever came of that.
     */
    public function handle(
        VersionControlFinder $services,
        IntegrationSecretReader $keys,
        SecretStorage $secrets,
        LoggerInterface $log,
    ): void {
        try {
            $server = $this->permit->host();
            $key = $keys->open($this->permit, $server);

            $services->enderAt($this->permit->provider)->endKey($server, $key);
        } catch (Throwable $failure) {
            $log->warning('The key of a disconnected account goes on working at its service.', [
                'provider' => $this->permit->provider,
                'exception' => $failure,
            ]);
        }

        $secrets->erase($this->secretReference);
    }
}
