<?php

declare(strict_types=1);

namespace Domain\Questions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a record a question shows is drawn: a picture in the card, or a line that opens it.
 */
enum ShownType: string
{
    use ComparesSelf;

    case Picture = 'picture';
    case File = 'file';
    case Document = 'document';
    case Artifact = 'artifact';
}
