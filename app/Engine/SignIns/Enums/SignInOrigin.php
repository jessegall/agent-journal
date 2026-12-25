<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a sign-in came from.
 */
enum SignInOrigin: string
{
    use ComparesSelf;

    /**
     * Someone filled in the form.
     */
    case Form = 'form';

    /**
     * Someone took it over from the program on their machine.
     */
    case Machine = 'machine';
}
