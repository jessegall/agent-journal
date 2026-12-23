<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\AcceptJournalInvite\AcceptJournalInviteCommand;
use Domain\JournalLinks\Data\Contract\AcceptAnswerData;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Http\Requests\JournalInviteAcceptRequest;
use Illuminate\Http\JsonResponse;

/**
 * Opens the chat of an invite with the journal that has its code.
 */
final readonly class AcceptJournalInviteController
{
    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * Makes the chat as who made the invite, and answers with the link and who is in it here.
     */
    public function __invoke(JournalInviteAcceptRequest $request): JsonResponse
    {
        $question = $request->question();
        $invite = $request->inviteFor($question);
        $command = new AcceptJournalInviteCommand($invite->id, $question);

        try {
            $answer = $this->current->actingAs(
                $invite->actor_id,
                fn (): AcceptAnswerData => $this->commands->dispatch($command),
            );
        } catch (JournalLinkRefused $refused) {
            throw ContractRefused::because($refused);
        }

        return new JsonResponse($answer, JsonResponse::HTTP_CREATED);
    }
}
