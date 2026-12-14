<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\JournalData;
use App\Engine\Publishing\Contracts\AgentFile;

/**
 * One file of a version as it was written: its destination, the SHA-256 digest of its text and its size.
 */
final class PublishedFileData extends JournalData
{
    public function __construct(
        public readonly string $destination,
        public readonly string $digest,
        public readonly int $bytes,
    ) {}

    /**
     * The file as a version lists it.
     */
    public static function fromAgentFile(AgentFile $file): self
    {
        $contents = $file->contents();

        return self::from([
            'destination' => $file->destination()->key(),
            'digest' => hash('sha256', $contents),
            'bytes' => strlen($contents),
        ]);
    }
}
