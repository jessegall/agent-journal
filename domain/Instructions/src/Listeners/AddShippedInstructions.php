<?php

declare(strict_types=1);

namespace Domain\Instructions\Listeners;

use App\Engine\Updates\Events\UpdateChanged;
use App\Events\UserCreated;
use Domain\Instructions\Shipping\ShippedInstructionWriter;

/**
 * Writes the records of the shipped instructions once the journal has its first user, and as an update ends.
 */
final readonly class AddShippedInstructions
{
    public function __construct(private ShippedInstructionWriter $writer) {}

    /**
     * Writes the pieces of the version that runs now.
     */
    public function handle(UserCreated|UpdateChanged $event): void
    {
        $this->writer->write();
    }
}
