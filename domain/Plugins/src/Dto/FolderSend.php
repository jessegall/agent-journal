<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use SensitiveParameter;

/**
 * One sending of a folder's files from its machine: the process that sends, its own key and the folder.
 */
final readonly class FolderSend
{
    public function __construct(
        public string $processId,
        #[SensitiveParameter]
        public string $key,
        public string $folder,
    ) {}

    /**
     * The values of the sending as its script reads them, by name.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        return [
            'PROCESS' => $this->processId,
            'KEY' => $this->key,
            'FOLDER' => $this->folder,
        ];
    }

    /**
     * The script with this text, run as the sending process.
     */
    public function scriptOf(string $text): LinkedFolderScript
    {
        return new LinkedFolderScript($this->processId, $text, $this->key);
    }
}
