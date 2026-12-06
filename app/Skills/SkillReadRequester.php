<?php

declare(strict_types=1);

namespace App\Skills;

use App\Bus\Results\ResultFrameFactory;
use App\Skills\Contracts\Work\StackTransactionRunner;
use App\Skills\Events\SkillReadRequested;
use App\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Asks a session to read skills whole. An empty list asks nothing.
 */
final readonly class SkillReadRequester
{
    public function __construct(
        private ResultFrameFactory $replies,
        private StackTransactionRunner $transactions,
    ) {}

    /**
     * @param  list<string>  $keys
     */
    public function request(StackTarget $target, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->transactions->run(fn () => $this->requestRead($target, $keys));
    }

    /**
     * @param  list<string>  $keys
     */
    private function requestRead(StackTarget $target, array $keys): void
    {
        $requestId = strtolower((string) Str::ulid());

        $this->replies->afterCommit(new SkillReadRequested(
            $target->sessionId,
            $keys,
            $requestId,
            (int) CarbonImmutable::now()->format('Uu'),
        ));
    }
}
