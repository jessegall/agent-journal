<?php

declare(strict_types=1);

namespace Domain\Skills\Listeners;

use App\Engine\Updates\Events\UpdateChanged;
use App\Events\UserCreated;
use Domain\Skills\Shipping\ShippedSkillWriter;

/**
 * Adds the skills the journal ships once it has its first user, and gives them their new text as an update ends.
 */
final readonly class AddShippedSkills
{
    public function __construct(private ShippedSkillWriter $writer) {}

    /**
     * Writes the skills of the version that runs now.
     */
    public function handle(UserCreated|UpdateChanged $event): void
    {
        $this->writer->write();
    }
}
