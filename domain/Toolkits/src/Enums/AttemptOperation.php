<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a worker reports about its attempt at a build: that it claims the queued build, how far it came, or how it ended.
 */
enum AttemptOperation: string
{
    use ComparesSelf;

    case Claim = 'claim';
    case Checkpoint = 'checkpoint';
    case Finish = 'finish';
}
