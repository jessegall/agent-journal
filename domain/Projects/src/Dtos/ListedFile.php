<?php

declare(strict_types=1);

namespace Domain\Projects\Dtos;

use App\Engine\Data\JournalDto;

/**
 * One file of a file list: its mode, the id Git gives its contents, its size and whether Git tracks it.
 */
final class ListedFile extends JournalDto
{
    public function __construct(
        public readonly string $mode,
        public readonly string $blob,
        public readonly int $bytes,
        public readonly bool $isTracked,
    ) {}

    /**
     * The file with its mode, contents id, size and tracking.
     */
    public static function of(string $mode, string $blob, int $bytes, bool $isTracked): self
    {
        return self::from(['mode' => $mode, 'blob' => $blob, 'bytes' => $bytes, 'isTracked' => $isTracked]);
    }

    /**
     * The file's mode and contents id as one value, equal for two files with the same contents and mode.
     */
    public function identity(): string
    {
        return "{$this->mode} {$this->blob}";
    }

    /**
     * Whether the other file differs only in its mode, such as a script made executable.
     */
    public function differsOnlyInModeFrom(self $other): bool
    {
        return $this->blob === $other->blob && $this->mode !== $other->mode;
    }
}
