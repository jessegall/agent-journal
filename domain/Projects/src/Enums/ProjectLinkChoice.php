<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the user decides about the folder a computer reported for a project's link.
 */
enum ProjectLinkChoice: string
{
    use ComparesSelf;

    case Confirm = 'confirm';
    case KeepFiles = 'keep_files';
    case Cancel = 'cancel';
}
