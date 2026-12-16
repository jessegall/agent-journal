<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a page stands in the side navigation, in the order the sections are drawn: talking to agents first, then the
 * work given to them, the knowledge they keep and the project files.
 */
enum NavigationSection: string
{
    use ComparesSelf;

    case Main = 'main';
    case Work = 'work';
    case Knowledge = 'knowledge';
    case Projects = 'projects';

    /**
     * The section's place among the others, the first drawn first.
     */
    public function order(): int
    {
        return match ($this) {
            self::Main => 0,
            self::Work => 1,
            self::Knowledge => 2,
            self::Projects => 3,
        };
    }
}
