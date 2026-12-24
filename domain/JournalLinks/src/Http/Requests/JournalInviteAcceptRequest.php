<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Container\Attributes\Scoped;

/**
 * Another journal that joins with the code of an invite.
 */
#[Scoped]
final class JournalInviteAcceptRequest extends ContractRequest
{
    /**
     * What the other journal gave.
     */
    public function question(): AcceptRequestData
    {
        return AcceptRequestData::validateAndCreate($this->values());
    }

    /**
     * The invite the code belongs to; refused when there is none.
     */
    public function inviteFor(AcceptRequestData $question): JournalInvite
    {
        return JournalInvite::query()
            ->withCode($question->code)
            ->option()
            ->getOrThrow(ContractRefused::unknownInvite());
    }
}
