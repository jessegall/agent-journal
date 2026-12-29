<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the service shows a repository to an account.
 */
enum RepositoryReach
{
    use ComparesSelf;

    case Reading;
    case Reached;
    case NotReached;

    /**
     * The reach the service answered with.
     */
    public static function ofAnswer(bool $isReached): self
    {
        if ($isReached) {
            return self::Reached;
        }

        return self::NotReached;
    }
}
