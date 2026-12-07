<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Events\StateCommandReplied;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\Pipe;
use App\Bus\Results\ResultFrameFactory;
use App\Drivers\Hooks\CallStages\SettledCall;
use App\Drivers\Hooks\CallStages\WalkedCall;

/**
 * Gives the open attempt the commands and facts the states answered the hook with, in their order, for after the hook
 * commits; a command runs then under the hook's actor and authority.
 */
final readonly class PublishHookEffect implements Pipe
{
    public function __construct(private ResultFrameFactory $replies, private CurrentActor $actors) {}

    public function handle(WalkedCall $walked): SettledCall
    {
        foreach ($walked->reply->effects as $effect) {
            if (! $this->isCommandEffect($effect)) {
                $this->replies->afterCommit($effect);

                continue;
            }

            $this->replies->afterCommit(new StateCommandReplied(
                $walked->call->target,
                $effect,
                $this->actors->actor(),
                $this->actors->authority(),
            ));
        }

        return $walked->settled();
    }

    /**
     * @param  \App\Bus\Contracts\Command<*>|\App\States\Contracts\Events\Event  $effect
     * @phpstan-assert-if-true \App\Bus\Contracts\Command<*> $effect
     */
    private function isCommandEffect(\App\Bus\Contracts\Command|\App\States\Contracts\Events\Event $effect): bool
    {
        return $effect instanceof Command;
    }
}
