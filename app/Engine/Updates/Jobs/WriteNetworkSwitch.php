<?php

declare(strict_types=1);

namespace App\Engine\Updates\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\NetworkAddress;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Writes for the host whether it opens the pages on the home network, so a journal that was just installed opens there
 * before anybody looked at its settings.
 */
#[RunEvery(1)]
final class WriteNetworkSwitch implements ShouldQueue
{
    use Queueable;

    /**
     * Writes the switch; a journal with an address on the internet has none.
     */
    public function handle(UpdateFolder $folder, NetworkAddress $address): void
    {
        if ($address->isOffered()) {
            $folder->writeNetworkAddress();
        }
    }
}
