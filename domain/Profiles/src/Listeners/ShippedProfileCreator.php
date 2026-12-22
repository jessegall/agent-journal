<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Events\UserCreated;
use Domain\Profiles\Shipping\ShippedProfileWriter;

/**
 * Gives the journal's first user the profiles it ships.
 */
final readonly class ShippedProfileCreator
{
    public function __construct(private ShippedProfileWriter $writer) {}

    /**
     * Writes the shipped profiles once a user is there to own them.
     */
    public function handle(UserCreated $event): void
    {
        $this->writer->write();
    }
}
