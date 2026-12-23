<?php

declare(strict_types=1);

namespace Domain\Skills\Listeners;

use App\Events\UserCreated;
use Domain\Skills\Shipping\ShippedSkillWriter;

/**
 * Adds the skills the journal ships once it has its first user.
 */
final readonly class AddShippedSkills
{
    public function __construct(private ShippedSkillWriter $writer) {}

    /**
     * Writes the skills the journal ships once a user was created.
     */
    public function handle(UserCreated $event): void
    {
        $this->writer->write();
    }
}
