<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Memory\Models\Memory;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one memory.
 */
#[Scoped]
class MemoryRequest extends RecordRequest
{
    /**
     * The memory the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Memory
    {
        return once(fn (): Memory => Memory::query()->findOrFail($this->recordId()));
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
