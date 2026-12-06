<?php

declare(strict_types=1);

namespace App\Bus\Routines\Jobs;

use App\Bus\Dtos\TransactionSetup;
use App\Bus\Routines\ReadRoutinePage;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineScanPage;
use App\Bus\Transaction;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RoutineTicker implements ShouldQueue
{
    use Queueable;

    public function handle(RoutineQueue $queue, Transaction $transaction): void
    {
        if (! $queue->isEnabled()) {
            return;
        }

        $setup = TransactionSetup::forReading();
        $transaction->run(fn () => $this->scan($queue), $setup);
    }

    private function scan(RoutineQueue $queue): void
    {
        $page = new RoutineScanPage(null);

        do {
            $context = ResolverContext::of(['page' => $page]);
            $reader = ResolverFactory::build(ReadRoutinePage::class, $context);
            $runs = $reader->read();

            foreach ($runs as $run) {
                $queue->resume($run->id);
                $page = new RoutineScanPage($run->id);
            }
        } while ($runs->count() === RoutineScanPage::LIMIT);
    }
}
