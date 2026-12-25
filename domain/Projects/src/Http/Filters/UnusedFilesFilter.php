<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Projects\Enums\VolumeFault;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The groups of unused files: work that would be lost, what can be made again, and what the journal does not recognise.
 */
enum UnusedFilesFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';
    case Lost = 'lost';
    case Remakeable = 'remakeable';
    case Unrecognised = 'unrecognised';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('projects.filters.unused_files.label.all'),
            self::Lost => __('projects.filters.unused_files.label.lost'),
            self::Remakeable => __('projects.filters.unused_files.label.remakeable'),
            self::Unrecognised => __('projects.filters.unused_files.label.unrecognised'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Lost => $query->scopes(['withFaults' => [[VolumeFault::NotCurrent, VolumeFault::AgentDeleted]]]),
            self::Remakeable => $query->scopes(['withFaults' => [[VolumeFault::LeftAfterWork]]]),
            self::Unrecognised => $query->scopes([
                'withFaults' => [[VolumeFault::NotRecorded, VolumeFault::WrongLabels, VolumeFault::OtherJournal]],
            ]),
        };
    }
}
