<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\RefuseDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Models\Draft;

#[Handles(RefuseDraftCommand::class)]
final readonly class RefuseDraftHandler extends CommandHandler
{
    /**
     * Refuses the draft, unless its drafter filled it meanwhile.
     */
    public function handle(Draft $draft): Draft
    {
        $draft->refuseUnfilled();

        return $draft;
    }
}
