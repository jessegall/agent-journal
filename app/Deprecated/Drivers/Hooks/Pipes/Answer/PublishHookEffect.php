<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Events\StateCommandReplied;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Results\ResultFrameFactory;
use App\Deprecated\Drivers\Hooks\CallStages\SettledCall;
use App\Deprecated\Drivers\Hooks\CallStages\WalkedCall;
use App\Deprecated\States\Contracts\Events\Event;

/**
 * Gives the open attempt the commands and facts the states answered the hook with, in their order, for after the hook
 * commits; a command runs then under the hook's actor and authority.
 *
 * @deprecated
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
     * @param  Command<mixed>|Event  $effect
     *
     * @phpstan-assert-if-true Command<mixed> $effect
     */
    private function isCommandEffect(Command|Event $effect): bool
    {
        return $effect instanceof Command;
    }
}
