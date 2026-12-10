<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Concerns;

use App\Deprecated\Records\Contracts\ShareRecordProvider;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Records\Exceptions\ShareBudgetExceeded;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Records\LinkResolver;
use App\Deprecated\Sharing\Exceptions\ShareScopeTooLarge;
use App\Deprecated\Sharing\Exceptions\UnknownShareRecordType;
use App\Deprecated\Sharing\Support\Share\ShareBudget;
use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;
use App\Deprecated\Sharing\Support\Share\ShareLinkedCandidate;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Support\ShareSelection;
use App\Deprecated\Support\ShareTargetRequest;
use Illuminate\Support\Collection;

/**
 * Finds what a share of a root could include for the owner's preview: the root's card, then the records linked to it,
 * up to the budget's hops. The class using it takes a ShareRecordRegistry named shareRecords.
 *
 * @property-read ShareRecordRegistry $shareRecords
 *
 * @deprecated
 */
trait DiscoversShareScope
{
    private const int SHARE_TARGET_BATCH = 100;

    /**
     * @throws UnknownShareRecordType when the root's type is not registered for sharing
     * @throws RecordUnavailable when the root is missing or may not be disclosed
     * @throws ShareScopeTooLarge when finding the candidates would pass the budget
     */
    private function discoverShareScope(RecordIdentity $root, ShareBudget $budget): ShareCandidateReader
    {
        $provider = $this->shareRecords->provider($root->type);

        return $this->discoverFrom($root, $provider, $budget);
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
        $seen = [$this->shareRecordKey($root)];
        $sources = [$root];

        for ($hops = 1; $sources !== []; $hops++) {
            $next = [];

            foreach ($sources as $source) {
                $capabilities = $this->shareRecords->relations($source->type)->linkedCapabilities();

                if ($this->hasNoCapabilities($capabilities)) {
                    continue;
                }

                $budget->assertHopsWithinBudget($hops);

                foreach ($this->candidatesOf($source, $capabilities, $budget, $seen) as $candidate) {
                    $found[] = $candidate;
                    $next[] = $candidate->card->record;
                    $seen[] = $this->shareRecordKey($candidate->card->record);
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
            foreach (array_chunk(array_keys($linkOfId), self::SHARE_TARGET_BATCH) as $ids) {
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
        $provider = $this->shareRecords->provider($type);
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

    private function shareRecordKey(RecordIdentity $record): string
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
        $touching = LinkResolver::touchingKeyOldest($source->type, $source->id, $limit);

        return $touching->many()->resolve();
    }

    /**
     * @param  list<string>  $capabilities
     *
     * @phpstan-assert-if-true array{} $capabilities
     */
    private function hasNoCapabilities(array $capabilities): bool
    {
        return $capabilities === [];
    }

    /**
     * @param  array<array-key, mixed>  $seen
     * @param  list<string>  $capabilities
     */
    private function isNewSupportedTarget(
        RecordIdentity $target,
        array $seen,
        string $type,
        array $capabilities,
    ): bool {
        return ! in_array($this->shareRecordKey($target), $seen, true)
            && $this->shareRecords->has($type)
            && $this->shareRecords->get($type)->advertisesAnyOf($capabilities);
    }

    /**
     * @param  array<array-key, mixed>  $ofId
     */
    private function hasMatchingLink(ShareRecordCard $card, string $type, array $ofId): bool
    {
        return $card->record->type === $type && array_key_exists($card->record->id, $ofId);
    }
}
