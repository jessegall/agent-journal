<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * Where a project's files come from: a Git repository, a folder on the user's machine, a folder on the server, or the
 * journal itself.
 */
enum ProjectSourceType
{
    use ComparesSelf;

    case Repository;
    case Machine;
    case Server;
    case Journal;

    /**
     * The icon of the source.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Repository => Icon::Branch,
            self::Machine => Icon::Laptop,
            self::Server => Icon::Project,
            self::Journal => Icon::Journal,
        };
    }
}
