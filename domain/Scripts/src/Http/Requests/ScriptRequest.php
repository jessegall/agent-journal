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
    /**
     * The script the address names; not found when it does not exist.
     */
    public function record(): Script
    {
        return $this->makeStore(ScriptsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the script's id.
     */
    protected function routeParameter(): string
    {
        return 'script';
    }
}
