<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Exceptions\StartRefused;
use App\Bus\Contracts\OuterTransactionOwner;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\EffectRefused;
use App\Bus\Effects\EffectStack;
use App\Bus\Effects\SettleEffect;
use App\Bus\Effects\TransactionOutcomeFailed;
use App\Bus\Enums\EffectOutcome;
use App\Bus\Transaction;
use App\Docker\Dtos\Container;
use App\Sessions\SessionDriverLock;
use Closure;
use Throwable;

final readonly class AgentContainerPreparation
{
    public function __construct(
        private CurrentEffectStack $effects,
        private SettleEffect $settlement,
        private SessionDriverLock $locks,
        private Transaction $transaction,
        private OuterTransactionOwner $outerOwner,
    ) {}

    public function assertAvailable(string $sessionId): void
    {
        $this->locks->assertHeld($sessionId);

        if ($this->transaction->isOpen() && $this->outerOwner->effectOutcome() === null) {
            throw EffectRefused::for('container preparation', 'it must run outside SQL transactions');
        }
    }

    /**
     * @param  Closure(): Container  $prepare
     * @param  Closure(Container): bool  $bind
     */
    public function untilBound(string $sessionId, Closure $prepare, Closure $bind): Container
    {
        $stack = new EffectStack();

        try {
            $container = $this->effects->within(
                $stack,
                fn () => $this->assertAvailable($sessionId),
                $prepare,
            );

            $stack->assertHealthy();
            $stack->seal();
        } catch (Throwable $failure) {
            $this->settle($stack, EffectOutcome::RolledBack, $sessionId);

            throw $failure;
        }

        try {
            $bound = $bind($container);
        } catch (TransactionOutcomeFailed $failure) {
            $this->settle($stack, $failure->outcome, $sessionId);

            throw $failure;
        } catch (Throwable $failure) {
            $this->settlement->run($stack, EffectOutcome::Unknown);

            throw $failure;
        }

        if (! $bound) {
            $this->settle($stack, EffectOutcome::RolledBack, $sessionId);

            throw StartRefused::changedContainer($container->name);
        }

        $this->settlement->run($stack, EffectOutcome::Committed);

        return $container;
    }

    private function settle(EffectStack $stack, EffectOutcome $outcome, string $sessionId): void
    {
        try {
            $this->locks->assertHeld($sessionId);
        } catch (Throwable $failure) {
            $this->settlement->run($stack, EffectOutcome::Unknown);
            $this->settlement->notify($failure);

            return;
        }

        $this->settlement->run($stack, $outcome);
    }
}
