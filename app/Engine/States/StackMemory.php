<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Dto\KnownStack;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;

/**
 * Keeps each stack a transaction read, as nobody else can change what that transaction sees. A frame that comes or goes
 * makes the stack be read again.
 */
#[Scoped]
final class StackMemory
{
    /**
     * The stacks read, by the id of their actor.
     *
     * @var array<string, KnownStack>
     */
    private array $stacks = [];

    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * The stack as this transaction read it before, or as it reads it now; always read anew outside a transaction.
     *
     * @param  string  $actorId
     * @param  Closure(): KnownStack  $read
     * @return KnownStack
     */
    public function remember(string $actorId, Closure $read): KnownStack
    {
        if ($this->database->transactionLevel() === 0) {
            return $read();
        }

        return $this->stacks[$actorId] ??= $read();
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
}
