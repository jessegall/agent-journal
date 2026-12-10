<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ReadShare;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\CurrentTransaction;
use App\Messages\Contracts\AdmittedAudience;
use App\Deprecated\Records\Contracts\ShareBudget as ShareBudgetContract;
use App\Deprecated\Records\Dtos\ShareRelation;
use App\Deprecated\Records\Enums\ShareRelationType;
use App\Deprecated\Records\Exceptions\ShareBudgetExceeded;
use App\Deprecated\Resolvers\Sharing\ShareResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Exceptions\ShareReadNested;
use App\Deprecated\Sharing\Exceptions\ShareReadRefused;
use App\Deprecated\Sharing\Exceptions\UnknownShareRecordType;
use App\Deprecated\Sharing\Exceptions\UnknownShareRelation;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ReadPermitIssuer;
use App\Deprecated\Sharing\Support\Share\ShareBudget;
use App\Deprecated\Sharing\Support\Share\ShareCursor;
use App\Deprecated\Sharing\Support\Share\ShareCursorSigner;
use App\Deprecated\Sharing\Support\Share\ShareLocation;
use App\Deprecated\Sharing\Support\Share\ShareReadHop;
use App\Deprecated\Sharing\Support\Share\ShareReadPath;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\SharedPage;
use App\Deprecated\Sharing\Support\SharedPageItem;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Reads\Contracts\ReadMeter;
use App\Deprecated\Support\ShareContentRequest;
use App\Deprecated\Support\ShareRecordPage;
use App\Deprecated\Support\ShareRelationRequest;
use App\Deprecated\Support\ShareTargetRequest;
use App\Deprecated\Sharing\Commands\ReadShare\ReadShareCommand;

/**
 * Reads one shared page inside the bus transaction: the share row locked for reading, its authority and every step
 * of the path checked in that snapshot, the record and its lists read within the read budget, and the audit row
 * appended before the page is returned. A known link that may not be read is refused and audited, not thrown.
 *
 * @deprecated
 */
final readonly class ReadShareHandler extends SharingCommandHandler
{
    private const int CHILDREN_PAGE = 50;

    public function __construct(
        private CurrentTransaction $currentTransaction,
        private ReadPermitIssuer $permits,
        private AdmittedAudience $recipients,
        private ShareRecordRegistry $records,
        private ShareCursorSigner $cursors,
        private ReadMeter $meter,
    ) {}

    /**
     * @throws ShareReadNested when the read is not the request's top-level command
     * @throws ShareBudgetExceeded when the read would pass its budget
     */
    public function handle(ReadShareCommand $command): SharedPage
    {
        if ($this->currentTransaction->commandName() !== ReadShareCommand::class) {
            throw ShareReadNested::insideAnother();
        }

        $permit = $this->permits->take($command->permitReference);

        $share = ShareResolver::one($permit->shareId)->locked()->resolve();

        $root = $share->root;

        if ($this->hasUnreadableRoot($share, $root)) {
            return $this->deny($share, 'share');
        }

        return $this->readApprovedPath($share, $root, $command);
    }

    /**
     * Every step is a linked record the current scope approves over a link that still exists, and that its provider
     * may still disclose now; children are read through their parent's page, never by path.
     */
    private function followsApprovedSteps(Share $share, RecordIdentity $root, ShareReadPath $path): bool
    {
        $from = $root;

        foreach ($path->hops as $hop) {
            $relation = $this->records->relation($from->type, $hop->relation);

            if ($this->hasUnreadableLink($relation, $share, $from, $hop)
            ) {
                return false;
            }

            $from = $hop->target;
        }

        return true;
    }

    /**
     * @throws ShareBudgetExceeded
     * @throws ShareReadRefused when the cursor belongs to another place
     */
    private function read(
        Share $share,
        RecordIdentity $target,
        ShareReadPath $path,
        ReadShareCommand $command,
    ): SharedPage {
        $budget = ShareBudget::forRead($this->meter);
        $provider = $this->records->provider($target->type);
        $content = $budget->run(fn () => $provider->content(new ShareContentRequest($target), $budget));
        $linked = $this->linkedFrom($share, $target, $budget);
        [$children, $next] = $this->childrenOf($share, $target, $path, $command->cursor, $budget);
        $body = $command->isHead ? '' : $content->body;
        $budget->chargeRendered(strlen($body) + strlen($content->card->title));

        return new SharedPage(
            true,
            $content->card->title,
            $content->card->publicationVersion,
            $body,
            $linked,
            $children,
            $next,
        );
    }

    /**
     * The approved records linked from the target that their providers may disclose now.
     *
     * @return list<SharedPageItem>
     */
    private function linkedFrom(Share $share, RecordIdentity $target, ShareBudgetContract $budget): array
    {
        $cards = [];

        foreach ($share->approvedTargetsFrom($target) as $type => $targets) {
            if (! $this->records->has($type)) {
                continue;
            }

            $provider = $this->records->provider($type);

            $page = $budget->run(
                fn () => $provider->readTargets(new ShareTargetRequest([$target], $targets), $budget),
            );

            array_push($cards, ...array_map(SharedPageItem::fromCard(...), $page->eligible));
        }

        return $cards;
    }

    /**
     * One page of the target's first owned relation, and the signed cursor of the next page.
     *
     * @return array{list<SharedPageItem>, string|null}
     *
     * @throws ShareReadRefused
     */
    private function childrenOf(
        Share $share,
        RecordIdentity $target,
        ShareReadPath $path,
        string|null $cursor,
        ShareBudgetContract $budget,
    ): array {
        $typeRelations = $this->records->relations($target->type)->relations;

        $relations = array_filter(
            $typeRelations,
            fn ($relation) => $relation->type === ShareRelationType::Owned,
        );

        $owned = array_values(
            $relations,
        );

        if (! $this->hasVisibleRecords($owned)) {
            return [
                [],
                null,
            ];
        }

        $relation = $owned[0]->name;

        $location = new ShareLocation(
            $share->id,
            $share->scope_version,
            $path->text,
            $relation,
            ShareLocation::ORDER_WRITTEN_THEN_ID,
        );

        $continuation = $this->continuation($cursor, $location);
        $provider = $this->records->provider($target->type);

        $page = $budget->run(
            fn () => $provider->readRelated(
                new ShareRelationRequest($target, $relation, self::CHILDREN_PAGE, $continuation),
                $budget,
            ),
        );

        $next = $this->next($page, $location);

        return [
            array_map(SharedPageItem::fromCard(...), $page->eligible),
            $next,
        ];
    }

    private function deny(Share $share, string $reason): SharedPage
    {
        $share->createShareAudit(ShareAuditType::ReadRefused, ActorReference::system(), $reason);

        return SharedPage::refused();
    }

    private function continuation(string|null $cursor, ShareLocation $location): string|null
    {
        if ($cursor === null) {
            return null;
        }

        return $this->cursors->read($cursor, $location)->continuation;
    }

    private function next(ShareRecordPage $page, ShareLocation $location): string|null
    {
        if ($page->continuation === null) {
            return null;
        }

        return $this->cursors->write(
            new ShareCursor($location, $page->continuation),
        );
    }

    private function readAndAudit(
        Share $share,
        RecordIdentity $root,
        ShareReadPath $path,
        ReadShareCommand $command,
    ): SharedPage {
        $page = $this->read($share, $path->target($root), $path, $command);
        $share->createShareAudit(ShareAuditType::ReadAllowed, ActorReference::system());

        return $page;
    }

    private function readApprovedPath(Share $share, RecordIdentity $root, ReadShareCommand $command): SharedPage
    {
        try {
            $path = ShareReadPath::parse($command->path, $root, $this->records);
        } catch (ShareReadRefused|UnknownShareRelation|UnknownShareRecordType) {
            return $this->deny($share, 'path');
        }

        if (! $this->followsApprovedSteps($share, $root, $path)) {
            return $this->deny($share, 'path');
        }

        return $this->readAndAudit($share, $root, $path, $command);
    }

    /** @phpstan-assert-if-true !array{} $owned */
    private function hasVisibleRecords(mixed $owned): bool
    {
        return $owned !== [];
    }

    private function hasUnreadableRoot(Share $share, RecordIdentity $root): bool
    {
        return ! $share->isReadableNow()
            || ! $share->isGrantedByOneOf($this->recipients->userIds())
            || ! $this->records->provider($root->type)->canDisclose($root);
    }

    private function hasUnreadableLink(
        ShareRelation $relation,
        Share $share,
        RecordIdentity $from,
        ShareReadHop $hop,
    ): bool {
        return $relation->type !== ShareRelationType::Linked
            || ! $share->isApprovedOverLiveLink($from, $hop->target)
            || ! $this->records->provider($hop->target->type)->canDisclose($hop->target);
    }
}
