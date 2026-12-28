<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a document is: a text of its own, or the report an agent hands in on its work.
 */
enum DocumentType: string
{
    use ComparesSelf;

    case Document = 'document';
    case Report = 'report';
}
