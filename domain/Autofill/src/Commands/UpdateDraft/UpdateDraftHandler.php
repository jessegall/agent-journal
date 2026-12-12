<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\UpdateDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Models\Draft;

#[Handles(UpdateDraftCommand::class)]
final readonly class UpdateDraftHandler extends CommandHandler
{
    /**
     * Updates the draft.
     */
    public function handle(Draft $draft, UpdateDraftData $data): Draft
    {
        $draft->updateWith($data);

        return $draft;
    }
}
