<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\Option;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps what an action changed from the request that ran it until the browser asks for the page it goes back to.
 */
final readonly class ActionChangeStore
{
    /**
     * How long the browser has to ask for that page, in seconds.
     */
    private const int KEPT_SECONDS = 60;

    public function __construct(private Repository $cache, private Guard $guard) {}

    /**
     * Keeps the changes of the action with the id the browser gave it.
     */
    public function keep(string $actionId, ActionChanges $changes): void
    {
        $this->cache->put($this->keyOf($actionId), $changes->groups, self::KEPT_SECONDS);
    }

    /**
     * Gives the changes of the action and forgets them; none for an action that never ran or was asked for already.
     *
     * @param  string  $actionId
     * @return Option<ActionChanges>
     */
    public function take(string $actionId): Option
    {
        return Option::fromValue($this->cache->pull($this->keyOf($actionId)))
            ->map(static fn (array $groups): ActionChanges => new ActionChanges($groups));
    }

    /**
     * The key of an action of the viewer.
     */
    private function keyOf(string $actionId): string
    {
        return "action-changes.{$this->guard->id()}.{$actionId}";
    }
}
