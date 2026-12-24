<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Scripts\Models\Script;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one script.
 */
#[Scoped]
class ScriptRequest extends RecordRequest
{
    /**
     * The script the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Script
    {
        return once(fn (): Script => Script::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the script's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'script';
    }
}
