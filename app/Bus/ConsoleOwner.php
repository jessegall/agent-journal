<?php

declare(strict_types=1);

namespace App\Bus;

use App\Access\Contracts\JournalAdmission;
use App\Access\Values\OwnerAuthority;
use App\Actors\Contracts\CurrentActorSetter;
use App\Exceptions\ConsoleOwnerMissing;
use App\Support\ActorReference;
use Closure;
use Illuminate\Support\Str;

/**
 * A console command acting as the journal's configured owner: the owner the admission names, under an owner
 * authority, until the command finishes, so the next command starts with no actor.
 */
final readonly class ConsoleOwner
{
    public function __construct(
        private JournalAdmission $admission,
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
        $owner = $this->admission->owner();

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

        return $this->within(fn (): mixed => $this->key->within($key, fn (): mixed => $work($key)));
    }
}
