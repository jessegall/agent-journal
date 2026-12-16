<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;

/**
 * One generation of a folder that kept its own Docker, named so its Docker can be removed after the folder is gone.
 */
final class DockerStoreFolderData extends JournalData
{
    public function __construct(
        public readonly string $storageId,
        public readonly string $generation,
    ) {}
}
