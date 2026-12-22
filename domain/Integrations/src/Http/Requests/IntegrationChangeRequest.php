<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one prepared change.
 */
#[Scoped]
final class IntegrationChangeRequest extends RecordRequest
{
    /**
     * The change the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationChange
    {
        return once(fn (): IntegrationChange => IntegrationChange::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the change's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'change';
    }
}
