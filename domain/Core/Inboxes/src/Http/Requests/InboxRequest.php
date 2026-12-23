<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one inbox.
 */
#[Scoped]
class InboxRequest extends RecordRequest
{
    /**
     * The inbox the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Inbox
    {
        return once(fn (): Inbox => Inbox::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the inbox's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'inbox';
    }
}
