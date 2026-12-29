<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Machine\MachineShares;
use App\Engine\Shell\Enums\LineShortageCause;
use Illuminate\Support\Number;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The first command in the line that waits, since when, and what for.
 */
final class LineWait extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $processId,
        public readonly int $since,
        public readonly LineShortage $shortage,
    ) {}

    /**
     * Why the line waits, as an agent and a user read it.
     */
    public function reason(): string
    {
        if ($this->shortage->cause->is(LineShortageCause::Processor)) {
            return __('core.engine.shell.memory_wait.processor');
        }

        if ($this->shortage->cause->is(LineShortageCause::TerminalMemory)) {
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
