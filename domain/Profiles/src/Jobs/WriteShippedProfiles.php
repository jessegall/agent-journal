<?php

declare(strict_types=1);

namespace Domain\Profiles\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Profiles\Shipping\ShippedProfileWriter;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Brings the profiles the journal ships in line with this version after an update.
 */
#[RunEvery(5)]
final class WriteShippedProfiles implements BusMessage, ShouldQueue
{
    /**
     * Writes the profiles that changed and takes away those no longer shipped.
     */
    public function handle(ShippedProfileWriter $writer): void
    {
        $writer->write();
    }
}
