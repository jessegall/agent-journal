<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\JournalLinks\Contracts\SignInEnder;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Illuminate\Contracts\Queue\ShouldQueue;
use Psr\Log\LoggerInterface;

/**
 * Ends a sign-in the tunnel no longer uses at its service, unless its key is used elsewhere too, and erases the key
 * here.
 */
final readonly class EndTunnelSignIn implements BusMessage, ShouldQueue
{
    public function __construct(
        public string $tunnelId,
        public string $provider,
        public string $keyReference,
        public SignInDetails $details,
        public bool $isKeyShared,
    ) {}

    /**
     * Ends the sign-in the tunnel has now; none for one nobody signed in to.
     *
     * @param  JournalTunnel  $tunnel
     * @return Option<self>
     */
    public static function of(JournalTunnel $tunnel): Option
    {
        return $tunnel->key_reference->map(static fn (string $reference): self => new self(
            $tunnel->id,
            $tunnel->provider,
            $reference,
            $tunnel->signInDetails(),
            $tunnel->is_key_shared,
        ));
    }

    /**
     * Ends the sign-in. The key is erased here as well when its service is not reached.
     */
    public function handle(
        TunnelFinder $services,
        TunnelKeySafe $keys,
        SecretStorage $secrets,
        LoggerInterface $log,
    ): void {
        $enders = $services->find($this->provider)
            ->filter(fn (Tunnel $service): bool => $service instanceof SignInEnder && ! $this->isKeyShared);

        foreach ($enders as $service) {
            try {
                $key = $keys->openReference($this->keyReference, $this->tunnelId);

                $service->end(new SignIn($key, $this->details, $this->isKeyShared));
            } catch (SignInRefused|SecretServiceUnreachable|SecretUnreadable $failure) {
                $log->warning('A sign-in of a tunnel was not ended at its service.', [
                    'provider' => $this->provider,
                    'reason' => $failure::class,
                ]);
            }
        }

        $secrets->erase($this->keyReference);
    }
}
