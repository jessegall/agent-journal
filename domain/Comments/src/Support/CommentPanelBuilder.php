<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Support\RecordNumberWriter;
use Carbon\CarbonImmutable;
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
use Illuminate\Container\Attributes\Scoped;

/**
 * Builds the comments that stand beside a text or in the section of a record.
 */
#[Scoped]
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
        $receipts = $this->receiptsOf($talks);
        $names = $this->names->namesOfOwnersOrGone($comments->concat($receipts));
        $awayIds = $this->awayIdsAmong($receipts);
        $texts = $this->numbers->textsOf($comments->pluck('text', 'id')->all());
        $items = [];

        foreach ($talks as $talk) {
            foreach ($talk as $comment) {
                $items[] = PanelCommentData::ofComment($comment, $names[$comment->actor_id], $texts[$comment->id]);
            }

            $last = array_key_last($items);

            $delivery = Option::fromArraysValue($receipts, $comment->id)
                ->map(static fn (CommentReceipt $receipt): CommentDeliveryData => self::deliveryTo(
                    $receipt,
                    $names[$receipt->actor_id],
                    in_array($receipt->actor_id, $awayIds, true),
                ));

            $items[$last] = $items[$last]->withDelivery($delivery);
        }

        return $items;
    }

    /**
     * The receipt that says how far the last comment of each talk has come, by the id of the comment: of the agent that
     * read it before any other, or else of the first that was told of it. A comment another wrote has none.
     *
     * @param  list<non-empty-list<Comment>>  $talks
     * @return array<string, CommentReceipt>
     */
    private function receiptsOf(array $talks): array
    {
        $viewerId = $this->current->actor()->actorId();
        $receipts = [];

        foreach (array_map(array_last(...), $talks) as $comment) {
            if ($comment->actor_id !== $viewerId) {
                continue;
            }

            $read = $comment->receipts->first(static fn (CommentReceipt $receipt): bool => $receipt->isRead());

            foreach (Option::fromValue($read ?? $comment->receipts->first()) as $receipt) {
                $receipts[$comment->id] = $receipt;
            }
        }

        return $receipts;
    }

    /**
     * The actor ids of the receipts whose agent is away.
     *
     * @param  array<string, CommentReceipt>  $receipts
     * @return list<string>
     */
    private function awayIdsAmong(array $receipts): array
    {
        if ($receipts === []) {
            return [];
        }

        $actorIds = array_values(array_unique(array_column($receipts, 'actor_id')));

        return $this->agents->findMany(AgentFilters::forActors($actorIds), $this->away);
    }

    /**
     * How far the comment has come at the agent of the receipt.
     */
    private static function deliveryTo(CommentReceipt $receipt, string $agentName, bool $isAway): CommentDeliveryData
    {
        return CommentDeliveryData::from([
            'state' => CommentDelivery::of($receipt->asResource(), $isAway),
            'agentName' => $agentName,
            'readAt' => $receipt->first_read_at->map(self::isoOf(...)),
        ]);
    }

    /**
     * A stored time as an ISO 8601 text.
     */
    private static function isoOf(string $stored): string
    {
        return CarbonImmutable::parse($stored)->toIso8601String();
    }
}
