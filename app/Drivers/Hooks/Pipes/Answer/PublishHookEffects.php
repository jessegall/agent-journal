<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Events\StateCommandAnswered;
use App\Bus\Answers\AnswerFrames;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\SettledCall;
use App\Drivers\Hooks\CallStages\WalkedCall;

/**
 * Gives the open attempt the commands and facts the states answered the hook with, in their order, for after the hook
 * commits; a command runs then under the hook's actor and authority.
 */
final readonly class PublishHookEffects implements Pipe
{
    public function __construct(private AnswerFrames $answers, private CurrentActor $actors) {}

    public function handle(WalkedCall $walked): SettledCall
    {
        foreach ($walked->answer->effects as $effect) {
            if (! $effect instanceof Command) {
                $this->answers->afterCommit($effect);

                continue;
            }

            $this->answers->afterCommit(new StateCommandAnswered(
                $walked->call->target,
                $effect,
                $this->actors->actor(),
                $this->actors->authority(),
            ));
        }

        return $walked->settled();
    }
}
