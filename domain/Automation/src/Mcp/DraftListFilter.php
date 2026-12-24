<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The one way the tools list drafts: all of them.
 */
enum DraftListFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';

    #[Override]
    public function label(): string
    {
        return __('automation.mcp.all');
    }

    #[Override]
    public function filter(Builder $query): void {}
}
