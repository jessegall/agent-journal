<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use SensitiveParameter;

/**
 * A script for the machine of a linked folder: the id of its process, its text, and the key the process is known by
 * while it runs.
 */
final readonly class LinkedFolderScript
{
    public function __construct(
        public string $processId,
        public string $text,
        #[SensitiveParameter]
        public string $key,
    ) {}
}
