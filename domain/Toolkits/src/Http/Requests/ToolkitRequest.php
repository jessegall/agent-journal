<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * What a page of the toolkits is requested with: the catalogue entry its address names, when it names one.
 */
#[Scoped]
class ToolkitRequest extends RecordRequest
{
    #[Override]
    public function record(): ToolkitEntry
    {
        return once(fn (): ToolkitEntry => ToolkitEntry::query()->available()->findOrFail($this->recordId()));
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'entry';
    }
}
