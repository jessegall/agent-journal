<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Artifacts\Commands\ForgetLinkSecret\ForgetLinkSecretCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Erases the sealed secret of a link that no longer opens; tried again while the credentials container is away.
 */
#[Queue('long'), Connection('long')]
final class EraseLinkSecret implements BusMessage, ShouldQueue
{
    /**
     * How often it is tried before it is given up.
     */
    public int $tries = 20;

    /**
     * The seconds between two tries.
     */
    public int $backoff = 60;

    public function __construct(public readonly string $artifactId, public readonly string $secretReference) {}

    /**
     * Erases the secret, and only then lets the link forget where it was.
     */
    public function handle(SecretStorage $secrets, CommandBus $commands): void
    {
        $secrets->erase($this->secretReference);

        $commands->dispatch(new ForgetLinkSecretCommand($this->artifactId, $this->secretReference));
    }
}
