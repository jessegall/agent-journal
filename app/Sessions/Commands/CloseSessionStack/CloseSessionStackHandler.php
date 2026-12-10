<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CloseSessionStack;

use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\States\Concerns\ResolvesTargetStacks;
use App\States\StackTransaction;
use Carbon\CarbonImmutable;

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
