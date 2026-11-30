<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the tunnel stands: the address services return to, if any, whether a gateway opens it and is open now, and
 * the gateways the owner may configure here, with their secrets such as a master password.
 */
#[TypeScript]
final class TunnelView extends Data
{
    public function __construct(
        public readonly string $address,
        public readonly bool $hasGateway,
        public readonly bool $isGatewayRunning,
        /** @var list<string> */
        public readonly array $gatewayKeys,
    ) {}
}
