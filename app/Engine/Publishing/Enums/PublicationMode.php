<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * When a file the journal gives an agent is published: by hand, or as soon as it changes.
 */
enum PublicationMode: string
{
    use ComparesSelf;

    case Automatically = 'automatically';
    case ByHand = 'by_hand';
}
