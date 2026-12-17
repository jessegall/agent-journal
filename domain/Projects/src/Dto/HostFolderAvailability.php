<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * Whether the installation lets a project use a folder of the server, or reaches projects only through volumes.
 */
final class HostFolderAvailability extends JournalDto
{
    public function __construct(public readonly bool $isAvailable) {}
}
