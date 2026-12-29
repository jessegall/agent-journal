<?php

declare(strict_types=1);

namespace Domain\Instructions\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Instructions\Shipping\ShippedInstructionWriter;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives the records of the shipped instructions what an update ships.
 */
#[RunEvery(5)]
final class WriteShippedInstructions implements BusMessage, ShouldQueue
{
    /**
     * Writes the pieces that differ.
     */
    public function handle(ShippedInstructionWriter $writer): void
    {
        $writer->write();
    }
}
