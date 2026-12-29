<?php

declare(strict_types=1);

namespace Domain\Machines\Mcp;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Selects all connected machines or those ready for new work.
 */
enum MachineListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Online = 'online';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('machines.all'),
            self::Online => __('machines.online'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        if ($this->is(self::Online)) {
            $query->scopes(['takingWork']);
        }
    }
}
