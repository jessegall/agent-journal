<?php

declare(strict_types=1);

namespace Tests\Fixtures\JournalModels\Models;

use App\Deprecated\Models\Support\JournalModel;
use Tests\Fixtures\JournalModels\Resources\KeptRecordResource;

/**
 * A model on the journal's base, which the check passes.
 */
final class KeptRecord extends JournalModel
{
    public function asResource(): KeptRecordResource
    {
        return KeptRecordResource::from($this);
    }
}
