<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What GitHub's REST API gives that is no record: a file it keeps elsewhere, the text of a file, or the changes of a pull
 * request.
 */
enum GithubRestForm: string
{
    use ComparesSelf;

    case File = 'file';
    case Raw = 'raw';
    case Diff = 'diff';
}
