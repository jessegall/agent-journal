<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\UpdateDraft;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Resources\DraftResource;

/**
 * Gives the fields of a waiting draft the values its drafter wrote.
 *
 * @extends DraftCommand<DraftResource>
 */
#[InternalCommand]
final readonly class UpdateDraftCommand extends DraftCommand
{
    public function __construct(
        #[Target(Draft::class)]
        public string $draftId,
        public UpdateDraftData $data,
    ) {}
}
