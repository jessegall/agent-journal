<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Withdraws one invite.
 */
#[Scoped]
final class JournalInviteWithdrawRequest extends RecordRequest
{
    /**
     * The invite the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): JournalInvite
    {
        return JournalInvite::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the invite's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'invite';
    }
}
