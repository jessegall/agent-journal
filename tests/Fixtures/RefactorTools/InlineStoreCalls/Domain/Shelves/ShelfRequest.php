<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

use App\Http\Requests\RecordRequest;
use Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves\Models\Shelf;

/**
 * The shelf a request names.
 */
final class ShelfRequest extends RecordRequest
{
    public function record(): Shelf
    {
        return $this->makeStore(ShelvesStore::class)->findOrFail($this->recordId());
    }
}
