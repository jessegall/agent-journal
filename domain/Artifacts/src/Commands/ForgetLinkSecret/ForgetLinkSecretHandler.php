<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ForgetLinkSecret;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactLink;

#[Handles(ForgetLinkSecretCommand::class)]
final readonly class ForgetLinkSecretHandler extends CommandHandler
{
    /**
     * Forgets it, and leaves a link that has another secret by now.
     *
     * @param  ForgetLinkSecretCommand  $command
     */
    public function handle(ForgetLinkSecretCommand $command): void
    {
        foreach (ArtifactLink::findById($command->artifactId) as $link) {
            foreach ($link->secret_reference as $reference) {
                if ($reference === $command->secretReference) {
                    $link->forgetSecret();
                }
            }
        }
    }
}
