<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\CloseSessionStack;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\StackTransaction;
use Carbon\CarbonImmutable;
use App\Deprecated\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;

/**
 * Closes the session's stack now; a session reserved but never started has none.
 *
 * @deprecated
 */
final readonly class CloseSessionStackHandler implements CommandHandler
{
    use ResolvesTargetStacks;

    public function __construct(private StackTransaction $transaction) {}

    public function handle(CloseSessionStackCommand $command): void
    {
        $target = AgentSessionResolver::one($command->sessionId)->resolve()->target;

        $this->transaction->assertOpen($target);

        $closedAt = CarbonImmutable::now();
        $stack = $this->lockedActiveStackOf($target);

        $stack->forAll(static fn (AgentStackRecord $open) => $open->closeAt($closedAt));
    }
}
