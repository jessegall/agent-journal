<?php

declare(strict_types=1);

namespace App\Bus\Effects;

use App\Bus\Contracts\PipelineRunner;
use App\Bus\Enums\EffectOutcome;
use App\Bus\Pipes\DrainEffect;
use Psr\Log\LoggerInterface;
use Throwable;

final readonly class SettleEffect
{
    public function __construct(
        private CurrentEffectStack $current,
        private PipelineRunner $pipelines,
        private LoggerInterface $logger,
    ) {}

    public function run(EffectStack $stack, EffectOutcome $outcome): bool
    {
        if ($outcome === EffectOutcome::Unknown) {
            $this->current->settle($stack->abandonToInventory(...));

            return false;
        }

        $settlement = $stack->claimSettlement($outcome);
        $this->current->settle(fn () => $this->drain($settlement));

        foreach ($settlement->failures() as $failure) {
            $this->notify($failure);
        }

        return $settlement->failures() === [];
    }

    public function notify(Throwable $failure): void
    {
        try {
            $this->logger->error('Could not settle an external effect.', ['exception' => $failure]);
        } catch (Throwable) {
            // Diagnostics must not interrupt release or replace its cause.
        }
    }

    private function drain(EffectSettlement $settlement): void
    {
        try {
            $this->pipelines->runSteps([DrainEffect::class], $settlement, EffectSettlement::class);
        } catch (Throwable $failure) {
            $this->notify($failure);
        } finally {
            $settlement->drain();
        }
    }
}
