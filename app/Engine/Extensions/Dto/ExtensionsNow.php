<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Updates\Dto\UpdateStatus;

/**
 * What the journal holds and what the updater does, read once for everything shown together.
 */
final class ExtensionsNow extends JournalDto
{
    /**
     * @param  array<string, InstalledExtension>  $installed  by their package
     * @param  UpdateStatus  $status
     * @param  Option<string>  $requestedVersionId  an install the updater has not started on
     * @param  Option<string>  $requestedRemovalId  a removal the updater has not started on
     */
    public function __construct(
        public readonly array $installed,
        public readonly UpdateStatus $status,
        public readonly Option $requestedVersionId,
        public readonly Option $requestedRemovalId,
    ) {}

    /**
     * The entry of the package; none for one the journal does not hold.
     *
     * @param  string  $package
     * @return Option<InstalledExtension>
     */
    public function entryOf(string $package): Option
    {
        return Option::fromArraysValue($this->installed, $package);
    }
}
