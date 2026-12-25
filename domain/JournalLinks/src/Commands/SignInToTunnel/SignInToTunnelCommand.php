<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignInToTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\SignIns\Dto\SignIn;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Resources\JournalTunnelResource;
use SensitiveParameter;

/**
 * Keeps the sign-in its service gave for a tunnel, in place of the one before, with its key sealed.
 *
 * @extends JournalTunnelCommand<JournalTunnelResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class SignInToTunnelCommand extends JournalTunnelCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $provider,
        #[SensitiveParameter]
        public SignIn $signIn,
    ) {}
}
