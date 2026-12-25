<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\RecordNumberWriter;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CommentDeliveryData;
use Domain\Comments\Data\CommentPanelData;
use Domain\Comments\Data\PanelCommentData;
use Domain\Comments\Enums\CommentDelivery;
use Domain\Comments\Models\Comment;
use Domain\Comments\Models\CommentReceipt;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AwayActorIds;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Builds the comments that stand beside a text or in the section of a record.
 */
final readonly class CommentPanelBuilder
{
    public function __construct(
        private ActorNameReader $names,
        private CurrentActor $current,
        private AgentsApi $agents,
        private AwayActorIds $away,
        private RecordNumberWriter $numbers,
    ) {}

    /**
     * The comments on the record that are not dealt with, each talk under the comment that starts it.
     */
    public function panelOf(RecordReference $record): CommentPanelData
    {
        return $this->panelWith($record, CommentTalks::onRecord($record)->open());
    }

    /**
     * Every comment on the record, those that are dealt with too.
     */
    public function fullPanelOf(RecordReference $record): CommentPanelData
    {
        return $this->panelWith($record, CommentTalks::onRecord($record)->all());
    }

    /**
     * The talk the comment stands in, also once it is dealt with.
     */
    public function talkPanelOf(Comment $comment): CommentPanelData
    {
        return $this->panelWith(RecordReference::fromText($comment->record), [CommentTalks::talkOf($comment)]);
    }

    /**
     * The comments on the messages of the chat that are not dealt with, without those on the chat itself.
     */
    public function messagePanelOf(RecordReference $chat): CommentPanelData
    {
        return $this->panelWith($chat, CommentTalks::onRecord($chat)->onMessages()->open());
    }

    /**
     * The talks as a page shows them, and where a new comment on the record is sent.
     *
     * @param  RecordReference  $record
     * @param  list<non-empty-list<Comment>>  $talks
     * @return CommentPanelData
     */
    private function panelWith(RecordReference $record, array $talks): CommentPanelData
    {
        return CommentPanelData::from([
            'comments' => $this->itemsOf($talks),
            'sendHref' => ReaderActionAddress::withoutRecord(CreateCommentCommand::class, [
                'record' => $record->toText(),
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }

    /**
     * The comments of the talks, one after the other. The last of each talk says how far it has come.
     *
     * @param  list<non-empty-list<Comment>>  $talks
     * @return list<PanelCommentData>
     */
    private function itemsOf(array $talks): array
    {
        $comments = collect($talks)->flatten();
        $names = $this->names->namesOfOwners($comments);
        $texts = $this->numbers->textsOf($comments->pluck('text', 'id')->all());
        $items = [];

        foreach ($talks as $talk) {
            foreach ($talk as $comment) {
                $items[] = PanelCommentData::ofComment($comment, $names[$comment->actor_id], $texts[$comment->id]);
            }

            $last = array_key_last($items);

            $items[$last] = $items[$last]->withDelivery($this->deliveryOf($comment));
        }

        return $items;
    }

    /**
     * How far the comment has come at the agent that was told of it, the one that read it before any other; none for a
     * comment another wrote or that no agent was told of.
     *
     * @param  Comment  $comment
     * @return Option<CommentDeliveryData>
     */
    private function deliveryOf(Comment $comment): Option
    {
        if ($comment->actor_id !== $this->current->actor()->actorId()) {
            return Option::fromValue(null);
        }

        $receipts = $comment->receipts;
        $read = $receipts->first(static fn (CommentReceipt $receipt): bool => $receipt->isRead());

        return Option::fromValue($read ?? $receipts->first())->map($this->deliveryTo(...));
    }

    /**
     * How far the comment has come at the agent of the receipt.
     */
    private function deliveryTo(CommentReceipt $receipt): CommentDeliveryData
    {
        $isAway = $this->agents->findMany(AgentFilters::forActors($receipt->actor_id), $this->away) !== [];

        return CommentDeliveryData::from([
            'state' => CommentDelivery::of($receipt->asResource(), $isAway),
            'agentName' => $this->names->nameOf($receipt->actor_id),
            'readAt' => $receipt->first_read_at,
        ]);
    }
}
