<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Domain\Problems\Contracts\ProblemChange;
use PhpOption\None;
use PhpOption\Option;

/**
 * What the owner does to every problem at once: show all hidden ones again.
 *
 * @deprecated
 */
enum ProblemBulkAction: string implements ProblemChange
{
    case ShowAll = 'show-all';

    /**
     * @return Option<string>
     */
    public function problemId(): Option
    {
        return None::create();
    }
}
