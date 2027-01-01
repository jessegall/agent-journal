<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\ForgetShareSecret;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\SharedLink;

#[Handles(ForgetShareSecretCommand::class)]
final readonly class ForgetShareSecretHandler extends CommandHandler
{
    /**
     * Clears the reference, unless a newer key is sealed by now.
     */
    public function handle(ForgetShareSecretCommand $command): void
    {
        SharedLink::forgetSecret($command->linkId, $command->secretReference);
    }
}
