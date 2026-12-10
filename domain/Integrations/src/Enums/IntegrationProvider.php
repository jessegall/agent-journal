<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service an owner connects an account of, so the journal reads on their behalf.
 *
 * @deprecated
 */
#[TypeScript]
enum IntegrationProvider: string
{
    case Github = 'github';

    public function label(): string
    {
        return match ($this) {
            self::Github => 'GitHub',
        };
    }
}
