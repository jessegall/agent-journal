<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The two parts of the list of integrations.
 */
enum IntegrationSection: string
{
    use ComparesSelf;

    /**
     * The services that come with the journal.
     */
    case BuiltIn = 'built-in';

    /**
     * The accounts somebody connected.
     */
    case Added = 'added';

    /**
     * What stands above it.
     */
    public function label(): string
    {
        return __("integrations.sections.{$this->value}");
    }
}
