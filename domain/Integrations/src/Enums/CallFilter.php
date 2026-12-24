<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which calls of an integration show: all, or those with one outcome.
 */
enum CallFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Done = 'done';
    case Refused = 'refused';
    case Denied = 'denied';
    case NoAnswer = 'no_answer';

    #[Override]
    public function label(): string
    {
        if ($this->is(self::All)) {
            return __('integrations.calls.all');
        }

        return CallOutcome::from($this->value)->label();
    }

    #[Override]
    public function filter(Builder $query): void
    {
        if ($this->isNot(self::All)) {
            $query->scopes(['withOutcome' => CallOutcome::from($this->value)]);
        }
    }
}
