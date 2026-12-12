<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The request of a page about one memory.
 */
final class MemoryRequest extends RecordRequest
{
    /**
     * The memory the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Memory
    {
        return Memory::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the memory's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'memory';
    }
}
