<?php

declare(strict_types=1);

namespace Domain\Documents\Concerns;

use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\ShareContentRequest;
use App\Support\ShareRecordCard;
use App\Support\ShareRecordPage;
use App\Support\ShareRelationRequest;
use App\Support\ShareSelection;
use App\Support\ShareTargetRequest;
use Domain\Comments\Dtos\Support\PublicCommentSelection;
use Domain\Comments\Support\PublicComment;
use Domain\Comments\Support\PublicCommentPageResolver;
use Domain\Documents\Models\Document;

/**
 * For the share provider of one Documents record type: the root's card for a preview, the cards of a batch of
 * linked targets, read only among the published records of that type, and the parent's live comments a page at a
 * time; any other target is ineligible.
 *
 * @phpstan-require-implements ShareRecordProvider
 */
trait SharesPublishedRecords
{
    /**
     * @throws RecordUnavailable when the root is missing or not published
     */
    public function preview(ShareSelection $selection, ShareBudget $budget): ShareRecordCard
    {
        return $this->publishedCards(
            [$selection->root],
            $budget,
        )[0] ?? throw RecordUnavailable::forActor($selection->root);
    }

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage
    {
        $cards = $this->publishedCards($read->targets, $budget);
        $eligible = array_map(fn (ShareRecordCard $card) => $card->record, $cards);

        $unavailable = collect($read->targets)->reject(fn (RecordIdentity $target) => $this->isAmong($target, $eligible))->all();
        $ineligible = array_values($unavailable);

        return new ShareRecordPage($cards, $ineligible);
    }

    /**
     * A page of the parent's comments, live: an excerpt of each, and its quote only while the exact quoted text is
     * still in the parent's published body.
     */
    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage
    {
        if ($read->relation !== Document::SHARED_COMMENTS) {
            return new ShareRecordPage([], []);
        }

        $selection = new PublicCommentSelection($read->parent, $read->limit, $read->continuation);
        $page = PublicCommentPageResolver::of($selection)->resolve();
        $quoted = array_filter($page->comments, fn (PublicComment $comment) => $comment->quote !== null);
        $body = $this->quotedBody($quoted, $read, $budget);
        $cards = $this->commentCards($page->comments, $body, $budget);

        return new ShareRecordPage($cards, [], $page->next);
    }

    /**
     * The cards of the published records among these, of this provider's type, charging their titles as metadata.
     *
     * @param  list<RecordIdentity>  $records
     * @return list<ShareRecordCard>
     */
    private function publishedCards(array $records, ShareBudget $budget): array
    {
        $ofType = array_filter($records, fn (RecordIdentity $record) => $record->type === $this->linkType());
        $ids = array_values(array_map(fn (RecordIdentity $record) => $record->id, $ofType));

        $cards = $this->cardsAmong($ids);

        foreach ($cards as $card) {
            $budget->chargeMetadata($card->title);
        }

        return $cards;
    }

    /**
     * The quote while its exact text is in the body, the fixed label once it is not, none for a whole-record comment.
     */
    private static function quoteIn(string $body, string|null $quote = null): string|null
    {
        if ($quote === null) {
            return null;
        }

        if (self::containsQuote($body, $quote)) {
            return $quote;
        }

        return ShareRecordCard::QUOTE_NOT_IN_VERSION;
    }

    /**
     * @param  list<RecordIdentity>  $records
     */
    private function isAmong(RecordIdentity $target, array $records): bool
    {
        foreach ($records as $record) {
            if ($record->isSameAs($target)) {
                return true;
            }
        }

        return false;
    }

    abstract private function linkType(): string;

    /**
     * The parent's published body, read only when a comment quotes it.
     *
     * @param  array<int, PublicComment>  $quoted
     */
    private function quotedBody(array $quoted, ShareRelationRequest $read, ShareBudget $budget): string
    {
        if (! $this->hasQuoted($quoted)) {
            return '';
        }

        return $this->content(new ShareContentRequest($read->parent), $budget)->body;
    }

    /**
     * @param  list<string>  $ids
     * @return list<ShareRecordCard>
     */
    private function cardsAmong(array $ids): array
    {
        if (! $this->hasRecordIds($ids)) {
            return [];
        }

        return $this->cardsOf($ids);
    }

    /**
     * @param  list<string>  $ids
     * @return list<ShareRecordCard>
     */
    abstract private function cardsOf(array $ids): array;

    /**
     * @param  list<PublicComment>  $comments
     * @return list<ShareRecordCard>
     */
    private function commentCards(array $comments, string $body, ShareBudget $budget): array
    {
        $cards = [];

        foreach ($comments as $comment) {
            $budget->chargeMetadata($comment->excerpt);

            $quote = self::quoteIn($body, $comment->quote);

            $cards[] = new ShareRecordCard(
                $comment->comment,
                "Comment of {$comment->writtenAt}",
                '1',
                $comment->excerpt,
                $quote,
            );
        }

        return $cards;
    }

    private static function containsQuote(string $body, string $quote): bool
    {
        return str_contains($body, $quote);
    }

    /**
     * @param  array<array-key, mixed>  $quoted
     *
     * @phpstan-assert-if-true !array{} $quoted
     */
    private function hasQuoted(array $quoted): bool
    {
        return ! ($quoted === []);
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasRecordIds(array $ids): bool
    {
        return ! ($ids === []);
    }
}
