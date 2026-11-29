<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the Connect part of the Integrations reader needs: the service, the instance an earlier account of the owner
 * used there, and the account to connect again, or '' when Connect starts a new one.
 */
#[TypeScript]
final class IntegrationConnectPartData extends Data
{
    public function __construct(
        public readonly IntegrationServiceData $service,
        public readonly string $savedBase,
        public readonly string $reconnectAccountId,
    ) {}
}
