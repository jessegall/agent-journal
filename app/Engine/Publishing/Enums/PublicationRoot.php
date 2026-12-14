<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a file the journal gives an agent goes: the folder its program reads the journal's files from.
 */
enum PublicationRoot: string
{
    use ComparesSelf;

    case ProgramHome = 'program_home';
}
