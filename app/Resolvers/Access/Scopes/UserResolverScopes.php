<?php

declare(strict_types=1);

namespace App\Resolvers\Access\Scopes;

use App\Actors\PresenceWindow;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of UserResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait UserResolverScopes
{
    /**
     * Reads observedAt (CarbonImmutable) and window (PresenceWindow) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PRESENT_AT = self::scopePresentAt(...);

    /**
     * Reads email (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_EMAIL = self::scopeWithEmail(...);

    public const Closure ENABLED = self::scopeEnabled(...);

    public const Closure BY_NAME = self::scopeByName(...);

    public const Closure IN_ID_ORDER = self::scopeInIdOrder(...);

    public const Closure FIRST_MADE = self::scopeFirstMade(...);

    public const Closure SETUP_OWNER = self::scopeSetupOwner(...);

    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_DEFAULT_INBOX = self::scopeHoldingDefaultInbox(...);

    public const Closure DEFAULT_INBOX_IDS = self::scopeDefaultInboxIds(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopePresentAt(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->presentAt($observedAt, $window), $input->observedAt, $input->window);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithEmail(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $email) => $query->withEmail($email), $input->email);
    }

    public static function scopeEnabled(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->enabled());
    }

    public static function scopeByName(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byName());
    }

    public static function scopeInIdOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder());
    }

    public static function scopeFirstMade(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->firstMade());
    }

    public static function scopeSetupOwner(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->setupOwner());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingDefaultInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $input->inboxId);
    }

    public static function scopeDefaultInboxIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds());
    }

    public function presentAt(CarbonImmutable $observedAt, PresenceWindow $window): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $observedAt, PresenceWindow $window) => $query->presentAt($observedAt, $window), $observedAt, $window));
    }

    public function withEmail(string $email): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $email) => $query->withEmail($email), $email));
    }

    public function enabled(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->enabled()));
    }

    public function byName(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byName()));
    }

    public function inIdOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder()));
    }

    public function firstMade(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->firstMade()));
    }

    public function setupOwner(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->setupOwner()));
    }

    public function holdingDefaultInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $inboxId));
    }

    public function defaultInboxIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds()));
    }

    public function ofDefaultInbox(string $defaultInboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $defaultInboxId) => $query->whereRelatedKey('defaultInbox', $defaultInboxId), $defaultInboxId));
    }
}
