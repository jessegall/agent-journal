<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\SystemLog\Models\SystemLogEntry;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the page about one entry of the system log.
 */
#[Scoped]
final class SystemLogEntryRequest extends RecordRequest
{
    /**
     * The entry the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): SystemLogEntry
    {
        return once(fn (): SystemLogEntry => SystemLogEntry::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the entry's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'entry';
    }
}
