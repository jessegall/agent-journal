<?php

declare(strict_types=1);

namespace App\Sharing\Support\Share;

use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectSelection;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Exceptions\ShareBudgetExceeded;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Sharing\Exceptions\ShareScopeTooLarge;
use App\Sharing\Exceptions\UnknownShareRecordType;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\ShareRecordCard;
use App\Support\ShareSelection;
use App\Support\ShareTargetRequest;
use Illuminate\Support\Collection;

/**
 * Finds what a share of a root could include for the owner's preview: the root's card, then the records linked to it,
 * read by their own providers in batches of at most 100, up to the budget's hops. A target that lacks the needed
 * capabilities or that its provider calls ineligible is dropped, and the walk never leaves the root's project.
 */
final readonly class ShareScopeFinder
{
    private const int TARGET_BATCH = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private LinkResolver $link,

        // ----------[ Dependencies ]----------

        private ShareRecordRegistry $records,
        private CurrentProject $selections,

    ) {}

    /**
     * @throws UnknownShareRecordType when the root's type is not registered for sharing
     * @throws RecordUnavailable when the root is missing or may not be disclosed
     * @throws ShareScopeTooLarge when finding the candidates would pass the budget
     */
    public function discover(RecordIdentity $root, ShareBudget $budget): ShareCandidateReader
    {
        $provider = $this->records->provider($root->type);
        $reach = ProjectSelection::reachableFrom($provider->ownerOf($root));

        return $this->selections->within($reach, fn () => $this->discoverFrom($root, $provider, $budget));
    }

    /**
     * @throws RecordUnavailable
     * @throws ShareScopeTooLarge
     */
    private function discoverFrom(
        RecordIdentity $root,
        ShareRecordProvider $provider,
        ShareBudget $budget,
    ): ShareCandidateReader {
        try {
            if (! $budget->run(fn () => $provider->canDisclose($root))) {
                throw RecordUnavailable::forActor($root);
            }

            $card = $budget->run(fn () => $provider->preview(new ShareSelection($root, []), $budget));

            return new ShareCandidateReader($card, $this->linkedFrom($root, $budget));
        } catch (ShareBudgetExceeded $exceeded) {
            throw ShareScopeTooLarge::because($exceeded);
        }
    }

    /**
     * @return list<ShareLinkedCandidate>
     *
     * @throws ShareBudgetExceeded
     */
    private function linkedFrom(RecordIdentity $root, ShareBudget $budget): array
    {
        $found = [];
        $seen = [$this->key($root)];
        $sources = [$root];

        for ($hops = 1; $sources !== []; $hops++) {
            $next = [];

            foreach ($sources as $source) {
                $capabilities = $this->records->relations($source->type)->linkedCapabilities();

                if ($this->hasNoCapabilities($capabilities)) {
                    continue;
                }

                $budget->assertHopsWithinBudget($hops);

                foreach ($this->candidatesOf($source, $capabilities, $budget, $seen) as $candidate) {
                    $found[] = $candidate;
                    $next[] = $candidate->card->record;
                    $seen[] = $this->key($candidate->card->record);
                }
            }

            $sources = $next;
        }

        return $found;
    }

    /**
     * The disclosable records linked to the source whose type advertises one of the capabilities, read in one batch
     * per provider page. Every record on the other side of a link is charged, the dropped ones too.
     *
     * @param  list<string>  $capabilities
     * @param  list<string>  $seen
     * @return list<ShareLinkedCandidate>
     *
     * @throws ShareBudgetExceeded
     */
    private function candidatesOf(
        RecordIdentity $source,
        array $capabilities,
        ShareBudget $budget,
        array $seen,
    ): array {
        $links = $budget->run(
            fn () => $this->touchingLinks($source, $budget->mostLinks + 1),
        );

        $budget->chargeLinks($links->count());
        $budget->chargeRecords($links->count());
        $linkOfTarget = [];

        foreach ($links as $link) {
            [$type, $id] = $link->otherSideFromKey($source->type, $source->id);
            $target = new RecordIdentity($type, $id);

            if ($this->isNewSupportedTarget($target, $seen, $type, $capabilities)) {
                $linkOfTarget[$type][$id] = $link->id;
            }
        }

        $candidates = [];

        foreach ($linkOfTarget as $type => $linkOfId) {
            foreach (array_chunk(array_keys($linkOfId), self::TARGET_BATCH) as $ids) {
                $targets = array_map(fn (string $id) => new RecordIdentity($type, $id), $ids);

                foreach ($this->eligibleCards($source, $type, $targets, $budget) as $card) {
                    if ($this->hasMatchingLink($card, $type, $linkOfId)) {
                        $candidates[] = new ShareLinkedCandidate($card, $source, $linkOfId[$card->record->id]);
                    }
                }
            }
        }

        return $candidates;
    }

    /**
     * The cards the provider of the type calls eligible among one batch of targets, page after page.
     *
     * @param  list<RecordIdentity>  $targets
     * @return list<ShareRecordCard>
     *
     * @throws ShareBudgetExceeded
     */
    private function eligibleCards(
        RecordIdentity $source,
        string $type,
        array $targets,
        ShareBudget $budget,
    ): array {
        $provider = $this->records->provider($type);
        $cards = [];
        $continuation = null;

        do {
            $read = new ShareTargetRequest([$source], $targets, $continuation);
            $page = $budget->run(fn () => $provider->readTargets($read, $budget));
            array_push($cards, ...$page->eligible);
            $continuation = $page->continuation;
        } while ($page->hasMore());

        return $cards;
    }

    private function key(RecordIdentity $record): string
    {
        return "{$record->type}:{$record->id}";
    }

    /**
     * The links that touch the source, oldest first, at most this many.
     *
     * @return Collection<int, Link>
     */
    private function touchingLinks(RecordIdentity $source, int $limit): Collection
    {
        return $this->link->touchingKeyOldest($source->type, $source->id, $limit)->many()->resolve();
    }

    /**
     * @param  array<array-key, mixed>  $capabilities
     * @phpstan-assert-if-true array{} $capabilities
     */
    private function hasNoCapabilities(array $capabilities): bool
    {
        return $capabilities === [];
    }

    /**
     * @param  array<array-key, mixed>  $seen
     * @param  array<array-key, mixed>  $capabilities
     */
    private function isNewSupportedTarget(
        \App\Support\Data\RecordIdentity $target,
        array $seen,
        string $type,
        array $capabilities,
    ): bool
    {
        return ! in_array($this->key($target), $seen, true)
            && $this->records->has($type)
            && $this->records->get($type)->advertisesAnyOf($capabilities);
    }

    /** @param  array<array-key, mixed>  $linkOfId */
    private function hasMatchingLink(\App\Support\ShareRecordCard $card, string $type, array $linkOfId): bool
    {
        return $card->record->type === $type && array_key_exists($card->record->id, $linkOfId);
    }
}
