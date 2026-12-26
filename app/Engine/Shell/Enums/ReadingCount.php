<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What is counted of the commands that PHP and the program for hooks both read.
 */
enum ReadingCount: string
{
    use ComparesSelf;

    case Compared = 'compared';
    case Different = 'different';
    case PhpMicroseconds = 'php_microseconds';
    case ProgramMicroseconds = 'program_microseconds';
}
