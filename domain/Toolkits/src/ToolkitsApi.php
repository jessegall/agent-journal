<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\Toolkits\Models\ToolkitEntry;
use PhpOption\Option;

/**
 * The reads and writes of the Toolkits domain.
 */
final readonly class ToolkitsApi implements DomainApi
{
    /**
     * The catalogue entry, while it is not archived.
     *
     * @param  string  $id
     * @return Option<ToolkitEntry>
     */
    public function find(string $id): Option
    {
        return ToolkitEntry::query()->available()->whereKey($id)->option();
    }
}
