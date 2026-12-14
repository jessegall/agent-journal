<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Dtos\ListedFile;
use Domain\Projects\Enums\TransferChangeType;

/**
 * One file a transfer would change on the side it goes to: what happens to it, its size, whether Git tracks it and
 * whether only its mode differs.
 */
final class TransferChangeData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly TransferChangeType $type,
        public readonly int $bytes,
        public readonly bool $isTracked,
        public readonly bool $isModeOnly,
    ) {}

    /**
     * The change of the path with the size and tracking of the file it is about.
     */
    public static function of(string $path, TransferChangeType $type, ListedFile $file, bool $isModeOnly): self
    {
        return self::from([
            'path' => $path,
            'type' => $type,
            'bytes' => $file->bytes,
            'isTracked' => $file->isTracked,
            'isModeOnly' => $isModeOnly,
        ]);
    }

    /**
     * Whether a transfer moves the change unless the owner chooses otherwise: a tracked file only one side changed.
     */
    public function isMovedByDefault(): bool
    {
        return $this->isTracked && $this->type->isNot(TransferChangeType::ChangedOnBothSides);
    }

    /**
     * The change as one line for the machine's script: the direction, type, size, tracked or untracked, mode only or
     * not, and the path, split by tabs.
     */
    public function printedLine(string $direction): string
    {
        $tracking = $this->isTracked ? 'tracked' : 'untracked';
        $mode = $this->isModeOnly ? 'mode' : 'contents';

        return implode("\t", [$direction, $this->type->value, (string) $this->bytes, $tracking, $mode, $this->path]);
    }
}
