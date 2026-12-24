<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Data\Contract\PreviewRequestData;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of another journal for which chat the code of an invite opens.
 */
#[Scoped]
final class JournalInvitePreviewRequest extends ContractRequest
{
    /**
     * The invite the code belongs to; refused when there is none.
     */
    public function invite(): JournalInvite
    {
        $question = PreviewRequestData::validateAndCreate($this->values());

        return JournalInvite::query()
            ->withCode($question->code)
            ->option()
            ->getOrThrow(ContractRefused::unknownInvite());
    }
}
