<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Checks that a command of an actor is refused, and why.
 */
trait AssertsRefusals
{
    /**
     * @param  string  $reason
     * @param  Actor  $actor
     * @param  Command<mixed>  $command
     * @return void
     */
    private function assertRefused(string $reason, Actor $actor, Command $command): void
    {
        try {
            $this->asActor($actor, fn (): mixed => $this->dispatch($command));
        } catch (DomainRefusal $refusal) {
            $this->assertSame($reason, $refusal->getMessage());

            return;
        }

        $this->fail('The command was not refused.');
    }
}
