<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\UpdateDraft;

use App\Engine\Bus\Attributes\Target;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Models\Draft;

/**
 * Updates a draft with the chat its agent answers in, or with the agent's answer.
 */
final readonly class UpdateDraftCommand extends DraftCommand
{
    public function __construct(
        #[Target(Draft::class)]
        public string $draftId,
        public UpdateDraftData $data,
    ) {}
}
