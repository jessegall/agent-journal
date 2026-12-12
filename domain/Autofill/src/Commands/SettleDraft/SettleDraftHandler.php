<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\SettleDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Data\SettleDraftData;
use Domain\Autofill\Models\Draft;

#[Handles(SettleDraftCommand::class)]
final readonly class SettleDraftHandler extends CommandHandler
{
    /**
     * Updates the draft.
     */
    public function handle(Draft $draft, SettleDraftData $data): Draft
    {
        $draft->updateWith($data);

        return $draft;
    }
}
