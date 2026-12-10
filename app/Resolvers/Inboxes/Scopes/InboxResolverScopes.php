<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Scopes;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Models\Support\JournalBuilder;
use App\Support\Assign\AssigneeIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The scopes of InboxResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait InboxResolverScopes
{
    /**
     * Reads count (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_MEMBER_COUNT = self::scopeWithMemberCount(...);

    public const Closure ACTIVE = self::scopeActive(...);

    /**
     * Reads members (InboxMemberGroup) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ADDRESSED_TO = self::scopeAddressedTo(...);

    /**
     * Reads members (Option) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ADDRESSED_TO_IF_GIVEN = self::scopeAddressedToIfGiven(...);

    /**
     * Reads memberKey (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ADDRESSED_BY = self::scopeAddressedBy(...);

    /**
     * Reads members (InboxMemberGroup) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_EXACTLY = self::scopeWithExactly(...);

    public const Closure FORWARDING = self::scopeForwarding(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NAMED_ON_ID_PAGE = self::scopeNamedOnIdPage(...);

    public const Closure NAMED = self::scopeNamed(...);

    /**
     * Reads assignee (AssigneeIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure NAMED_FOR = self::scopeNamedFor(...);

    public const Closure UNNAMED = self::scopeUnnamed(...);

    /**
     * Reads ids (Builder) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITHOUT_IDS = self::scopeWithoutIds(...);

    /**
     * Reads from (CarbonImmutable) and until (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_MESSAGES_SENT_BETWEEN = self::scopeWithMessagesSentBetween(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FORWARDING_FOR = self::scopeForwardingFor(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ATTACHED_TO = self::scopeAttachedTo(...);

    /**
     * Reads name (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_NAME = self::scopeWithName(...);

    /**
     * Reads words (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LABEL_HOLDING = self::scopeLabelHolding(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithMemberCount(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $count) => $query->withMemberCount($count), $input->count);
    }

    public static function scopeActive(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAddressedTo(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->addressedTo($members), $input->members);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAddressedToIfGiven(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Option $members) => $query->addressedToIfGiven($members), $input->members);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAddressedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $memberKey) => $query->addressedBy($memberKey), $input->memberKey);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithExactly(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->withExactly($members), $input->members);
    }

    public static function scopeForwarding(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forwarding());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNamedOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->namedOnIdPage($page), $input->page);
    }

    public static function scopeNamed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->named());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeNamedFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $assignee) => $query->namedFor($assignee), $input->assignee);
    }

    public static function scopeUnnamed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unnamed());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithoutIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->withoutIds($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithMessagesSentBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->withMessagesSentBetween($from, $until), $input->from, $input->until);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForwardingFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->forwardingFor($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAttachedTo(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->attachedTo($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithName(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->withName($name), $input->name);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLabelHolding(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->labelHolding($words), $input->words);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function withMemberCount(int $count): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $count) => $query->withMemberCount($count), $count));
    }

    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->active()));
    }

    public function addressedTo(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->addressedTo($members), $members));
    }

    public function addressedToIfGiven(Option $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Option $members) => $query->addressedToIfGiven($members), $members));
    }

    public function addressedBy(string $memberKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $memberKey) => $query->addressedBy($memberKey), $memberKey));
    }

    public function withExactly(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->withExactly($members), $members));
    }

    public function forwarding(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->forwarding()));
    }

    public function namedOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->namedOnIdPage($page), $page));
    }

    public function named(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->named()));
    }

    public function namedFor(AssigneeIdentity $assignee): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $assignee) => $query->namedFor($assignee), $assignee));
    }

    public function unnamed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unnamed()));
    }

    public function withoutIds(Builder $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->withoutIds($ids), $ids));
    }

    public function withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->withMessagesSentBetween($from, $until), $from, $until));
    }

    public function forwardingFor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->forwardingFor($actor), $actor));
    }

    public function attachedTo(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->attachedTo($actor), $actor));
    }

    public function withName(string $name): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->withName($name), $name));
    }

    public function labelHolding(string $words): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->labelHolding($words), $words));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function forUser(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->whereRelatedKey('defaultInboxUsers', $userId), $userId));
    }

    public function forAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('defaultInboxAgents', $agentId), $agentId));
    }
}
