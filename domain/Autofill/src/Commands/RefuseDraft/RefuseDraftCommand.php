<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\RefuseDraft;

use App\Engine\Bus\Attributes\Target;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Models\Draft;

/**
 * Refuses a draft whose drafter ended its turn without filling it.
 */
final readonly class RefuseDraftCommand extends DraftCommand
{
    public function __construct(
        #[Target(Draft::class)]
        public string $draftId,
    ) {}
}
