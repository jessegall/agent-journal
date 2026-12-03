<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\Results\ResultFrames;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\Skills\Events\SkillReadAsked;
use App\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Asks a session to read skills whole. An empty list asks nothing.
 */
final readonly class SkillReadRequester
{
    public function __construct(
        private ResultFrames $replies,
        private StackTransactionRunner $transactions,
    ) {}

    /**
     * @param  list<string>  $keys
     */
    public function ask(StackTarget $target, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->transactions->run(function () use ($target, $keys): void {
            $askId = strtolower((string) Str::ulid());

            $this->replies->afterCommit(new SkillReadAsked(
                $target->sessionId,
                $keys,
                $askId,
                (int) CarbonImmutable::now()->format('Uu'),
            ));
        });
    }
}
