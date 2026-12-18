<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Autofill\Commands\DraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Data\DrafterChatData;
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

    /**
     * @param  CreateDraftData  $data
     * @param  Option<string>  $chatId  the chat of the actor's drafter; none before the first draft
     * @param  Option<DrafterChatData>  $newChat  the chat to start when there is none; none without an account
     */
    public function __construct(
        public CreateDraftData $data,
        public Option $chatId = new None(),
        public Option $newChat = new None(),
    ) {}
}
