<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * A folder that holds uploaded files.
 */
final class UploadFolder extends JournalDto
{
    /**
     * @param  string  $name  its place under the folder of all uploads, where the stored path of its files starts
     * @param  string  $path  where it lies on the server
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
    ) {}
}
