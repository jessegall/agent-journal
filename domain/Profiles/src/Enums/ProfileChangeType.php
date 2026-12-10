<?php

declare(strict_types=1);

namespace Domain\Profiles\Enums;

/**
 * What an activation did to one profile compared with its active revision: added it, changed it, or appended the same
 * configuration again.
 *
 * @deprecated
 */
enum ProfileChangeType: string
{
    case Added = 'added';
    case Changed = 'changed';
    case Unchanged = 'unchanged';
}
