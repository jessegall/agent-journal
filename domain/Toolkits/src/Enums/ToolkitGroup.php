<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The kind of tools a toolkit holds, by which the catalogue groups it; one made here stands under Custom.
 */
enum ToolkitGroup: string
{
    use ComparesSelf;

    case Languages = 'languages';
    case Databases = 'databases';
    case Cloud = 'cloud';
    case Build = 'build';
    case Containers = 'containers';
    case Custom = 'custom';

    /**
     * What the catalogue calls the group.
     */
    public function label(): string
    {
        return __("toolkits.groups.{$this->value}");
    }
}
