<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Leaves one shared chat.
 */
#[Scoped]
final class JournalLinkLeaveRequest extends RecordRequest
{
    /**
     * The link the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): JournalLink
    {
        return JournalLink::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the link's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'link';
    }
}
