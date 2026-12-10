<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Notifications\Data\NotificationChangePage;
use App\Deprecated\Notifications\Data\NotificationHistoryResetData;
use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Notifications\Support\NotificationHistoryPolicy;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Closure;
use Inertia\Inertia;
use Inertia\OptionalProp;
use PhpOption\Option;

/**
 * One selected read of notification history or replay: null when the actor may not read history or has no scope, the
 * reset value when its cursor no longer holds, and otherwise what the read delivers. Only the delivered page carries
 * scroll metadata.
 *
 * @deprecated
 */
final readonly class NotificationPanelRead
{
    public function __construct(
        private NotificationHistoryPolicy $policy,
        private CurrentActor $actors,
        private NotificationScopeKeyFactory $scopes,
    ) {}

    /**
     * @param  Closure(NotificationScope): mixed  $read
     * @param  Closure(mixed): mixed  $deliver
     */
    public function selected(Closure $read, Closure $deliver): OptionalProp
    {
        return Inertia::optional(fn (): mixed => $this->readWhenAdmitted($read, $deliver));
    }

    /**
     * @param  Closure(NotificationScope): mixed  $read
     * @param  Closure(mixed): mixed  $deliver
     */
    private function readWhenAdmitted(Closure $read, Closure $deliver): mixed
    {
        if (! $this->policy->canReadHistory()) {
            return null;
        }

        return $this->scope()
            ->map(fn (NotificationScope $scope): mixed => $this->readIn($scope, $read, $deliver))
            ->getOrElse(null);
    }

    /**
     * @param  Closure(NotificationScope): mixed  $read
     * @param  Closure(mixed): mixed  $deliver
     */
    private function readIn(NotificationScope $scope, Closure $read, Closure $deliver): mixed
    {
        try {
            $page = $read($scope);
        } catch (NotificationCursorInvalid) {
            return NotificationHistoryResetData::reset();
        }

        if ($this->isResetChange($page)) {
            return NotificationHistoryResetData::reset();
        }

        return $deliver($page);
    }

    /**
     * The acting actor's admitted scope, resolved only when a read is selected.
     *
     * @return Option<NotificationScope>
     */
    private function scope(): Option
    {
        $actor = $this->actors->actor();
        $key = $this->scopes->keyFor($actor);

        return RecipientScopeResolver::of($key, $actor)->resolve();
    }

    private function isResetChange(mixed $page): bool
    {
        return $page instanceof NotificationChangePage && $page->isReset;
    }
}
