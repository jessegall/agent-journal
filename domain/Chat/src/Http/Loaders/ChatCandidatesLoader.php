<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Inboxes\Contracts\InboxEligibility;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Data\ChatCandidatesData;
use Domain\Chat\Data\ChatInput;
use Domain\Chat\Support\ChatCatalogue;

/**
 * The users the viewer may add to a group chat it manages: those who may be invited and are not in it yet, at most
 * CANDIDATE_LIMIT of them.
 */
final readonly class ChatCandidatesLoader
{
    public const int CANDIDATE_LIMIT = 50;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private ChatCatalogue $chats,
        private InboxEligibility $eligibility,
        private ActorBatchLabelProvider $labels,

    ) {}

    public function __invoke(ChatInput $input): ChatCandidatesData
    {
        $this->chats->assertEdits($input->inboxId);

        $candidates = $this->candidatesFor($input->inboxId);

        $names = $this->labels->labelsFor($candidates);

        return ChatCandidatesData::from(['candidates' => array_map(fn (ActorReference $candidate) => [
            'actor' => $candidate->text(),
            'label' => $names->nameOf($candidate) ?? $candidate->id,
            'driver' => null,
        ], $candidates)]);
    }

    /** @return list<ActorReference> */
    private function candidatesFor(string $inboxId): array
    {
        $attached = $this->member->attachedTo([$inboxId], User::class)->resolve();

        $members = array_map(
            fn (ActorReference $member) => $member->id,
            $attached,
        );

        $canBeInvited = $this->eligibility->userIdsThatCanBeInvited(self::CANDIDATE_LIMIT);
        $outsiders = array_diff($canBeInvited, $members);
        $users = array_map(fn (string $userId) => ActorReference::ofClass(User::class, $userId), $outsiders);

        return array_values($users);
    }
}
