<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\FillDraft;

use App\Engine\Bus\Attributes\Target;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Models\Draft;

/**
 * Gives the fields of a waiting draft the values its drafter wrote.
 */
final readonly class FillDraftCommand extends DraftCommand
{
    public function __construct(
        #[Target(Draft::class)]
        public string $draftId,
        public FillDraftData $data,
    ) {}
}
