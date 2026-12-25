<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the user of a computer answered to the question whether its terminals take the files of this journal by themselves.
 */
enum UpdateAnswer: string
{
    use ComparesSelf;

    case Always = 'always';
    case Ask = 'ask';
}
