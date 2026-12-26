<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Machine\MachineShares;
use Illuminate\Support\Number;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The first command in the line that waits for free memory, since when, and what it is short of now.
 */
final class MemoryWait extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $processId,
        public readonly int $since,
        public readonly MemoryShortage $shortage,
    ) {}

    /**
     * Why the line waits, as an agent and a user read it.
     */
    public function reason(): string
    {
        if ($this->shortage->isOfTerminal) {
            return __('core.engine.shell.memory_wait.computer');
        }

        $amounts = [
            'free' => self::gigabytesOf($this->shortage->freeBytes),
            'needed' => self::gigabytesOf($this->shortage->neededBytes - $this->shortage->startingBytes),
        ];

        if ($this->shortage->startingBytes === 0) {
            return __('core.engine.shell.memory_wait.containers', $amounts);
        }

        return __('core.engine.shell.memory_wait.containers_starting', [
            ...$amounts,
            'starting' => self::gigabytesOf($this->shortage->startingBytes),
        ]);
    }

    /**
     * The bytes in gigabytes, with one decimal.
     */
    private static function gigabytesOf(int $bytes): string
    {
        return (string) Number::format($bytes / MachineShares::GIGABYTE, 1, locale: app()->getLocale());
    }
}
