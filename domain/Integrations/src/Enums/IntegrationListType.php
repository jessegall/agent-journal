<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a list a service declares holds, which decides how its items are named.
 */
enum IntegrationListType: string
{
    use ComparesSelf;

    case Issues = 'issues';
    case Repositories = 'repositories';
    case Items = 'items';

    /**
     * The name of a list of this type, as a person reads it.
     */
    public function label(): string
    {
        return __("integrations.lists.{$this->value}");
    }
}
