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
    protected const string PARAMETER = 'memory';

    /**
     * The memory the address names; not found when it does not exist.
     */
    public function record(): Memory
    {
        return $this->store(MemoryStore::class)->findOrFail($this->recordId());
    }
}
