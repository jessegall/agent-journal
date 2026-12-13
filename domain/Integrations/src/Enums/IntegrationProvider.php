<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An outside service an account can be made with.
 */
#[TypeScript]
enum IntegrationProvider: string
{
    case Github = 'github';

    /**
     * The service's name as a user reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Github => __('integrations.label'),
        };
    }
}
