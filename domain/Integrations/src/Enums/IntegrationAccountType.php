<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which service an account is of: one that ships with the journal and follows its checked file, or one its owner
 * described, which holds its actions and versions itself.
 */
enum IntegrationAccountType: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Described = 'described';
}
