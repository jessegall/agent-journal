<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request about one agent's folder in a project.
 */
#[Scoped]
final class ProjectCheckoutRequest extends RecordRequest
{
    /**
     * The checkout the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): ProjectCheckout
    {
        return ProjectCheckout::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the checkout's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'checkout';
    }
}
