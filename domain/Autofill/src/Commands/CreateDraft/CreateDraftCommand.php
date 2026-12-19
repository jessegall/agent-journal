<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Resources\DraftResource;

/**
 * Creates a draft of a creation dialog and writes its drafter the fields and the sentence, in the drafter's chat, made
 * first when the actor has none; a draft with neither a chat nor an account to start one on is refused.
 *
 * @extends DraftCommand<DraftResource>
 */
#[Atomic]
final readonly class CreateDraftCommand extends DraftCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateDraftData $data) {}
}
