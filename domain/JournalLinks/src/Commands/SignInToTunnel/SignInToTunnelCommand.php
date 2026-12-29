<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignInToTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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

    /**
     * @param  string  $provider
     * @param  SignIn  $signIn
     * @param  Option<string>  $seen  the mark of what was asked about before another account signs in
     */
    public function __construct(
        public string $provider,
        #[SensitiveParameter]
        public SignIn $signIn,
        public Option $seen = new None(),
    ) {}
}
