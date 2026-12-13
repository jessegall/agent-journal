<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\FillDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Models\Draft;

#[Handles(FillDraftCommand::class)]
final readonly class FillDraftHandler extends CommandHandler
{
    /**
     * Fills the draft.
     */
    public function handle(Draft $draft, FillDraftData $data): Draft
    {
        $draft->fillFields($data);

        return $draft;
    }
}
