<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ConnectGitServer;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\SignIns\Dto\SignIn;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Resources\IntegrationAccountResource;
use SensitiveParameter;

/**
 * Keeps a sign-in at a Git server as an account of the user, or as the new key of the one they have there.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class ConnectGitServerCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[SensitiveParameter]
        public SignIn $signIn,
    ) {}
}
