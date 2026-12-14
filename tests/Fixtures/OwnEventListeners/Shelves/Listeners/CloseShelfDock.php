<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnEventListeners\Shelves\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Tests\Fixtures\OwnEventListeners\Readers\ReadersDomain;

/**
 * A listener of the domain's own event that needs an optional domain.
 */
#[RequiresOptionalDomain(ReadersDomain::class)]
final readonly class CloseShelfDock
{
    public function handle(object $event): void {}
}
