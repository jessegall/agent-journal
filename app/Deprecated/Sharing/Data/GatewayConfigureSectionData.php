<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props of the form that configures a share gateway, a native part of the gateway settings: the gateways the
 * registry offers, the first chosen at the start.
 *
 * @deprecated
 */
#[TypeScript]
final class GatewayConfigureSectionData extends Data
{
    /**
     * @param  list<string>  $gatewayKeys
     */
    public function __construct(public readonly array $gatewayKeys) {}
}
