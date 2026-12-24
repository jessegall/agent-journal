<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Automation\Enums\AutomationStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Filters automation history by the state of the automation.
 */
enum AutomationListFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';
    case On = 'on';
    case Off = 'off';
    case Done = 'done';
    case NeedsYou = 'needs_you';

    #[Override]
    public function label(): string
    {
        if ($this === self::All) {
            return __('automation.mcp.all');
        }

        return AutomationStatus::from($this->value)->label();
    }

    #[Override]
    public function filter(Builder $query): void
    {
        if ($this !== self::All) {
            $query->where('status', $this->value);
        }
    }
}
