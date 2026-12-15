<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An outside service an account can be made with.
 */
#[TypeScript]
enum IntegrationProvider: string
{
    use ComparesSelf;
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

    /**
     * The mark of the service.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Github => Icon::Github,
        };
    }

    /**
     * One line on what connecting the service lets the journal do.
     */
    public function line(): string
    {
        return match ($this) {
            self::Github => __('integrations.provider.github.line'),
        };
    }

    /**
     * The address where connecting an account of the service starts.
     */
    public function connectHref(): string
    {
        return match ($this) {
            self::Github => route('setup.connect.github'),
        };
    }
}
