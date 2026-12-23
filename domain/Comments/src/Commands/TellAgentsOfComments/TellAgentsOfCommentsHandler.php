<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\TellAgentsOfComments;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAudienceReader;
use Domain\Comments\Support\CommentTalks;
use Generator;

/** Records which agents are told about open comments. */
#[Handles(TellAgentsOfCommentsCommand::class)]
final readonly class TellAgentsOfCommentsHandler extends CommandHandler
{
    public function __construct(private CommentAudienceReader $audience, private ActorResolver $actors) {}

    /**
     * Tells the agents of the newest comment of each open talk, unless an agent wrote it or somebody was told of it already.
     * An agent from before the comments had a state gets it first.
     *
     * @param  TellAgentsOfCommentsCommand  $command
     * @return Generator<int, PushRootStatesCommand>
     */
    public function handle(TellAgentsOfCommentsCommand $command): Generator
    {
        $record = RecordReference::fromText($command->record);
        $talks = CommentTalks::onRecord($record)->open();
        $workerIds = $this->audience->agentsOn($record);

        foreach ($talks as $talk) {
            $newest = $talk[array_key_last($talk)];

            if ($newest->receipts->isNotEmpty()) {
                continue;
            }

            $writerIds = array_map(static fn (Comment $comment): string => $comment->actor_id, $talk);
            $agentIds = $this->audience->agentsAmong([...$workerIds, ...$writerIds]);

            if (in_array($newest->actor_id, $agentIds, true)) {
                continue;
            }

            foreach ($agentIds as $agentId) {
                $agent = $this->actors->actorOf($agentId);

                yield new PushRootStatesCommand($agentId);

                $newest->tell($agent);
            }
        }
    }
}
