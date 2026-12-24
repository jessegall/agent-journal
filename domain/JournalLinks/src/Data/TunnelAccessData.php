<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\JournalLinks\Enums\TunnelState;
use Domain\JournalLinks\Models\JournalTunnel;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the chosen tunnel is opened with, for the settings to show and change. Of its key only that there is one.
 */
#[TypeScript]
final class TunnelAccessData extends JournalData
{
    /**
     * @param  string  $service  the name of the service
     * @param  string  $href  where a new server or key is sent
     * @param  bool  $hasServer  whether the service runs on a server the user names
     * @param  string  $server
     * @param  bool  $hasKey
     * @param  string  $keyHint
     * @param  bool  $isRefused  whether the service does not take the key
     * @param  Option<PageComponentData>  $picker  what a saved secret is chosen with
     */
    public function __construct(
        public readonly string $service,
        public readonly string $href,
        public readonly bool $hasServer,
        public readonly string $server,
        public readonly bool $hasKey,
        public readonly string $keyHint,
        public readonly bool $isRefused,
        public readonly Option $picker,
    ) {}

    /**
     * What the tunnel is opened with.
     *
     * @param  JournalTunnel  $tunnel
     * @param  Option<PageComponentData>  $picker
     * @return self
     */
    public static function ofTunnel(JournalTunnel $tunnel, Option $picker): self
    {
        $provider = $tunnel->provider;

        return new self(
            service: $provider->label(),
            href: route('journal-tunnels.update', $provider),
            hasServer: $provider->needsServer(),
            server: $tunnel->server->getOrElse(''),
            hasKey: $tunnel->key_reference->isDefined(),
            keyHint: $provider->keyHint(),
            isRefused: $tunnel->state->is(TunnelState::Refused),
            picker: $picker,
        );
    }
}
