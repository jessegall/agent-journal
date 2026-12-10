<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Bus\Exceptions\ConsoleOwnerMissing;
use Closure;
use Illuminate\Support\Str;
use App\Deprecated\Bus\RequestKey;

/**
 * A console command acting as the journal's configured owner: the owner the access settings name, under an owner
 * authority, until the command finishes, so the next command starts with no actor.
 *
 * @deprecated
 */
final readonly class ConsoleOwner
{
    public function __construct(
        private AccessConfiguration $access,
        private CurrentActorSetter $actors,
        private RequestKey $key,
    ) {}

    /**
     * Runs the work as the configured owner, then gives back the actor held before, also when the work throws.
     *
     * @template TResult
     *
     * @param  Closure(ActorReference): TResult  $work  takes the owner
     * @return TResult
     *
     * @throws ConsoleOwnerMissing
     */
    public function within(Closure $work): mixed
    {
        $owner = $this->access->owner();

        return $this->actors->within($owner, new OwnerAuthority('the console'), fn (): mixed => $work($owner));
    }

    /**
     * Runs the work as the configured owner under the given request key, or a new one, so its write runs once.
     *
     * @template TResult
     *
     * @param  Closure(string): TResult  $work  takes the request key
     * @return TResult
     *
     * @throws ConsoleOwnerMissing
     */
    public function withinKeyed(string|null $requestKey, Closure $work): mixed
    {
        $key = $requestKey ?? (string) Str::ulid();

        return $this->within(fn () => $this->withinKey($key, $work));
    }

    /**
     * @template TResult
     *
     * @param  Closure(string): TResult  $work
     * @return TResult
     */
    private function withinKey(string $key, Closure $work): mixed
    {
        return $this->key->within($key, fn () => $work($key));
    }
}
