<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Toolkits\Models\ToolkitEntry;
use Override;

/**
 * The catalogue entry a page is about.
 */
final class ToolkitEntryRequest extends RecordRequest
{
    #[Override]
    public function record(): ToolkitEntry
    {
        return ToolkitEntry::query()->available()->findOrFail($this->recordId());
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'entry';
    }
}
