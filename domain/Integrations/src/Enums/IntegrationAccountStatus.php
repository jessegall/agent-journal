<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an account stands: waiting for its token, or connected with it.
 */
#[TypeScript]
enum IntegrationAccountStatus: string
{
    case Waiting = 'waiting';
    case Connected = 'connected';
}
