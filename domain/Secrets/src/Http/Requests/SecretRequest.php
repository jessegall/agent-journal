<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Requests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Requests\RecordRequest;
use Domain\Secrets\Models\Secret;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one secret of the viewer.
 */
#[Scoped]
class SecretRequest extends RecordRequest
{
    /**
     * The secret the address names; not found when it does not exist or belongs to someone else.
     */
    #[Override]
    public function record(): Secret
    {
        return once(fn (): Secret => Secret::query()->forActor($this->viewer())->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the secret's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'secret';
    }

    /**
     * Who looks at the page.
     */
    private function viewer(): Actor
    {
        return $this->container->make(CurrentActor::class)->actor();
    }
}
