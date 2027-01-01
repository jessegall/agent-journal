<?php

declare(strict_types=1);

namespace App\Engine\Search\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the words of a search have to stand in a text.
 */
enum SearchMatching: string
{
    use ComparesSelf;

    case Phrase = 'phrase';
    case All = 'all';
    case Any = 'any';
}
