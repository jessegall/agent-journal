<?php

declare(strict_types=1);

namespace App\Asks;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Contracts\Work\StackTransactionRunner;
use App\Models\Asks\Ask;
use App\Models\Asks\AskLevel;
use App\Stacks\Contracts\Work\AgentStacks;
use App\Stacks\StartPayloads\AskLevelStart;
use App\Stacks\States;
use App\Support\ActorReference;
use Closure;

final readonly class AskAttention
{
    private const string CARD = 'card';

    public function __construct(
        private ActorAttention $attention,
        private AgentStacks $stacks,
        private StackTransactionRunner $transactions,
        private States $states,
    ) {}

    public function retainLevel(AskLevel $level): void
    {
        $holder = $level->actor();
        $this->offerNext($holder);
        $level->recordTurnRequest($this->requestTurn($holder, AttentionOrigin::ask($level->ask_id, $level->version)));
    }

    public function retainReply(Ask $ask, AskLevel $level, string $body): void
    {
        $level->answer($body, $this->requestTurn($ask->actor(), AttentionOrigin::askReply($ask->id)));
    }

    public function offerNext(ActorReference $holder): void
    {
        if (! $holder->isAgent()) {
            return;
        }

        $level = AskLevel::findNextFor($holder);

        if ($level !== null) {
            $this->stacks->offerFor($holder, $this->states->make(new AskLevelStart($level)));
        }
    }

    public function recover(): void
    {
        $this->recoverEach(function (AskLevel $pending): void {
            $this->transactions->run(fn () => $this->recoverLevel($pending->lockDelivery()));
        });
    }

    private function recoverLevel(AskLevel $level): void
    {
        $ask = Ask::findForAttention($level->ask_id);

        if ($level->attention === AskLevel::PENDING_DELIVERY) {
            $requester = $ask->actor();
            $level->recordAttention($this->requestTurn($requester, AttentionOrigin::askReply($ask->id)));
        }

        if (! $ask->open || $ask->version !== $level->version) {
            return;
        }

        $holder = $level->actor();
        $this->offerNext($holder);

        if ($level->turn_request === AskLevel::PENDING_DELIVERY) {
            $level->recordTurnRequest($this->requestTurn($holder, AttentionOrigin::ask($level->ask_id, $level->version)));
        }
    }

    private function requestTurn(ActorReference $actor, AttentionOrigin $origin): string
    {
        if (! $actor->isAgent()) {
            return self::CARD;
        }

        return $this->attention->request($actor, $origin)->requestId ?? AskLevel::PENDING_DELIVERY;
    }

    /**
     * @param  Closure(AskLevel): void  $recover
     */
    private function recoverEach(Closure $recover): void
    {
        AskLevel::query()->awaitingDeliveryOrCurrent()
            ->chunkById(50, function ($levels) use ($recover): void {
                foreach ($levels as $level) {
                    $recover($level);
                }
            });
    }
}
