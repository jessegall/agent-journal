<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Scripts\Models\ScriptStoreValue;
use Override;

/**
 * A request about one value a script keeps, named by the route value storeValue.
 */
final class ScriptStoreValueRequest extends RecordRequest
{
    /**
     * The value the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): ScriptStoreValue
    {
        return ScriptStoreValue::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the value's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'storeValue';
    }
}
