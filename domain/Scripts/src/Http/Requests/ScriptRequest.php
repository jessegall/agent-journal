<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\ScriptsStore;

/**
 * The request of a page about one script.
 */
final class ScriptRequest extends RecordRequest
{
    protected const string PARAMETER = 'script';

    /**
     * The script the address names; not found when it does not exist.
     */
    public function script(): Script
    {
        return $this->store(ScriptsStore::class)->findOrFail($this->recordId());
    }
}
