<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an agent reads of a document.
 */
enum DocumentScope: string
{
    use ComparesSelf;

    case Abstract = 'abstract';
    case Chapters = 'chapters';
    case Chapter = 'chapter';
    case Lines = 'lines';
    case Whole = 'whole';
    case Revisions = 'revisions';
}
