<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Memory\MemoryStore;
use Domain\Memory\Models\Memory;

/**
 * The request of a page about one memory.
 */
final class MemoryRequest extends RecordRequest
{
    /**
     * The memory the address names; not found when it does not exist.
     */
    public function record(): Memory
    {
        return $this->makeStore(MemoryStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the memory's id.
     */
    protected function routeParameter(): string
    {
        return 'memory';
    }
}
