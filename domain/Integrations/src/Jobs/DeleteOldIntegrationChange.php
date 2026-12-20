<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes the changes that ended more than a day ago, with everything they hold.
 */
#[RunEvery(30)]
final class DeleteOldIntegrationChange implements BusMessage, ShouldQueue
{
    /**
     * Deletes each outdated change.
     */
    public function handle(): void
    {
        IntegrationChange::query()->outdated()->get()->each->delete();
    }
}
