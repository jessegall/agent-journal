<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\TellAgentsOfComments;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAudienceReader;
use Domain\Comments\Support\CommentTalks;
use Generator;

/**
 * Records which agents are told about open comments.
 */
#[Handles(TellAgentsOfCommentsCommand::class)]
final readonly class TellAgentsOfCommentsHandler extends CommandHandler
{
    public function __construct(
        private CommentAudienceReader $audience,
        private ActorResolver $actors,
        private UserReader $users,
    ) {}

    /**
     * Notifies the agents of the newest comment of each open talk, unless an agent wrote it or it was read already.
     * An agent from before the comments had a state gets it first.
     *
     * @param  TellAgentsOfCommentsCommand  $command
     * @return Generator<int, PushRootStatesCommand>
     */
    public function handle(TellAgentsOfCommentsCommand $command): Generator
    {
        $record = RecordReference::fromText($command->record);
        $talks = CommentTalks::onRecord($record)->open();

        foreach ($talks as $talk) {
            $newest = $talk[array_key_last($talk)];

            if ($newest->receipts->isNotEmpty()) {
                continue;
            }

            $writerIds = array_map(static fn (Comment $comment): string => $comment->actor_id, array_reverse($talk));
            $audienceIds = $this->audience->agentsFor($newest->asResource());
            $agentIds = $this->audience->agentsAmong([...$writerIds, ...$audienceIds]);

            if (in_array($newest->actor_id, $agentIds, true)) {
                continue;
            }

            foreach ($this->toldOf($newest, $agentIds) as $agentId) {
                $agent = $this->actors->actorOf($agentId);

                yield new PushRootStatesCommand($agentId);

                $newest->tell($agent);
            }
        }
    }

    /**
     * Those that are notified of the comment: the agents it is for, and of what a user writes one agent alone. An agent
     * that answered in the talk goes before the others.
     *
     * @param  Comment  $comment
     * @param  list<string>  $agentIds
     * @return list<string>
     */
    private function toldOf(Comment $comment, array $agentIds): array
    {
        if ($this->users->among([$comment->actor_id]) === []) {
            return $agentIds;
        }

        return [...$this->audience->agentToNotify($agentIds)];
    }
}
