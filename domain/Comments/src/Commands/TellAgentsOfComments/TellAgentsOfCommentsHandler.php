<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\TellAgentsOfComments;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAudienceReader;
use Domain\Comments\Support\CommentTalks;
use Generator;
use Illuminate\Support\Arr;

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
        foreach ($this->commentedAmong($command->records) as $record) {
            yield from $this->tellOf(RecordReference::fromText($record));
        }
    }

    /**
     * The records that have comments, read together; one record is read with its comments.
     *
     * @param  list<string>  $records
     * @return list<string>
     */
    private function commentedAmong(array $records): array
    {
        if (count($records) < 2) {
            return $records;
        }

        $commented = [];

        foreach (array_chunk($records, QueryLimit::MOST_RECORDS) as $part) {
            $found = Comment::query()->onRecords($part)->distinct()->textsOf('record');
            $commented = [...$commented, ...$found];
        }

        return $commented;
    }

    /**
     * Notifies the agents of the open talks on one record.
     *
     * @param  RecordReference  $record
     * @return Generator<int, PushRootStatesCommand>
     */
    private function tellOf(RecordReference $record): Generator
    {
        foreach ($this->untoldTalksOn($record) as $talk) {
            $newest = array_last($talk);
            $writerIds = array_map(static fn (Comment $comment): string => $comment->actor_id, array_reverse($talk));
            $audienceIds = $this->audience->agentsFor($newest->asResource());

            $agentIds = $this->audience->readersAmong(
                $record,
                $this->audience->agentsAmong([...$writerIds, ...$audienceIds]),
            );

            foreach ($this->toldOf($newest, $agentIds) as $agentId) {
                $agent = $this->actors->actorOf($agentId);

                yield new PushRootStatesCommand($agentId);

                $newest->tell($agent);
            }
        }
    }

    /**
     * The open talks whose newest comment is of a user and was told to nobody yet.
     *
     * @param  RecordReference  $record
     * @return list<non-empty-list<Comment>>
     */
    private function untoldTalksOn(RecordReference $record): array
    {
        $talks = CommentTalks::onRecord($record)->open();
        $untold = array_filter($talks, static fn (array $talk): bool => array_last($talk)->receipts->isEmpty());

        if ($untold === []) {
            return [];
        }

        $newestWriterIds = array_map(static fn (array $talk): string => array_last($talk)->actor_id, $untold);
        $agentIds = $this->audience->agentsAmong(array_values(array_unique($newestWriterIds)));

        return array_values(Arr::reject(
            $untold,
            static fn (array $talk): bool => in_array(array_last($talk)->actor_id, $agentIds, true),
        ));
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
