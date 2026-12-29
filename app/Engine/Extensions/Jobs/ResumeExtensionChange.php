<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Writes the request of an approved change again when the updater has none of it, such as after a lost worker.
 */
#[RunEvery(1)]
final class ResumeExtensionChange implements ShouldQueue
{
    use Queueable;

    /**
     * Writes it again while it waits and no run is under way.
     */
    public function handle(UpdateFolder $folder, ExtensionInstallSupport $support): void
    {
        $change = PendingExtensionChange::query()->waiting()->first();

        if ($change === null || $support->unsupportedReason()->isDefined()) {
            return;
        }

        $now = CarbonImmutable::now();
        $status = $folder->status();

        $isAsked = $folder->requestedExtensionVersion()->isDefined()
            || $folder->requestedExtensionRemoval()->isDefined();

        if ($isAsked || $status->isUpdating($now) || ! $change->isOpen($status, $now)) {
            return;
        }

        $change->publishTo($folder, $now);
    }
}
