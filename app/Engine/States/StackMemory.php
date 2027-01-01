<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Models\ActorFrame;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * The frames of the stacks read in the transaction that runs, kept as they stand while frames come and go.
 */
#[Scoped]
final class StackMemory
{
    /**
     * The frames of each stack read, bottom first, by the id of their actor.
     *
     * @var array<string, list<ActorFrame>>
     */
    private array $stacks = [];

    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * The frames as this transaction holds them, or as it reads them now; always read anew outside a transaction.
     *
     * @param  string  $actorId
     * @param  Closure(): list<ActorFrame>  $read
     * @return list<ActorFrame>
     */
    public function remember(string $actorId, Closure $read): array
    {
        if ($this->database->transactionLevel() === 0) {
            return $read();
        }

        return $this->stacks[$actorId] ??= $read();
    }

    /**
     * The frames this transaction read before; none when it did not, or outside a transaction.
     *
     * @param  string  $actorId
     * @return Option<list<ActorFrame>>
     */
    public function recall(string $actorId): Option
    {
        // A stack without frames is one that was read too.
        if ($this->database->transactionLevel() === 0 || ! array_key_exists($actorId, $this->stacks)) {
            return new None();
        }

        return new Some($this->stacks[$actorId]);
    }

    /**
     * Changes the stack of the actor as the database was changed, when this transaction read it before.
     *
     * @param  string  $actorId
     * @param  Closure(list<ActorFrame>): list<ActorFrame>  $change  gives the frames in any order
     */
    public function change(string $actorId, Closure $change): void
    {
        foreach ($this->recall($actorId) as $frames) {
            $changed = $change($frames);

            usort($changed, static fn (ActorFrame $one, ActorFrame $other): int => $one->depth <=> $other->depth);

            $this->stacks[$actorId] = $changed;
        }
    }

    /**
     * What a walk within the transaction of another gives; none when it failed or needs a command of its own, and then
     * nothing of it is left. A conflict with another transaction is thrown on, so the whole command is done again.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $walk
     * @return Option<TResult>
     */
    public function attempt(Closure $walk): Option
    {
        try {
            return new Some($this->throughSavepoint($walk));
        } catch (Throwable $failure) {
            if (CommandBus::isConflict($failure)) {
                throw $failure;
            }

            report($failure);

            return new None();
        }
    }

    /**
     * Lets go of the stack of the actor.
     */
    public function forget(string $actorId): void
    {
        unset($this->stacks[$actorId]);
    }

    /**
     * Lets go of every stack.
     */
    public function clear(): void
    {
        $this->stacks = [];
    }

    /**
     * Does the work behind a savepoint, which clears the stacks as it begins and ends, and keeps them all the same once
     * it is done.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function throughSavepoint(Closure $work): mixed
    {
        $stacks = $this->stacks;

        $result = $this->database->transaction(function () use ($work, &$stacks): mixed {
            $this->stacks = $stacks;

            $given = $work();

            $stacks = $this->stacks;

            return $given;
        });

        $this->stacks = $stacks;

        return $result;
    }
}
