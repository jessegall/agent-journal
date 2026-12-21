<?php

declare(strict_types=1);

namespace Domain\Skills\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives the skills the journal ships their new text after an update.
 */
#[RunEvery(5)]
final class WriteShippedSkills implements BusMessage, ShouldQueue
{
    /**
     * Writes the skills whose text changed.
     */
    public function handle(ShippedSkillWriter $writer): void
    {
        $writer->write();
    }
}
