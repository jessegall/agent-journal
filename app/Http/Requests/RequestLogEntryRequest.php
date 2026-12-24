<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\RequestLog\Models\RequestLogEntry;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the page about one request the journal served.
 */
#[Scoped]
final class RequestLogEntryRequest extends RecordRequest
{
    /**
     * The served request the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): RequestLogEntry
    {
        return once(fn (): RequestLogEntry => RequestLogEntry::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the served request's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'entry';
    }
}
