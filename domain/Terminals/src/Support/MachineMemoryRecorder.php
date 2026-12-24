<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * Records the memory of the computer a terminal is on, which its waiter sends with a request now and then.
 */
final readonly class MachineMemoryRecorder
{
    /**
     * The header with all the memory in bytes and whether the computer is short of it, as total=<bytes>,short=<yes or no>.
     */
    public const string MEMORY_HEADER = 'Journal-Machine-Memory';

    public function __construct(private ReportedMemoryCache $reports) {}

    /**
     * Records the memory in the agent's request; most requests hold none, and one that cannot be read is left out.
     */
    public function record(string $actorId, Request $request): void
    {
        foreach (Option::fromValue($request->header(self::MEMORY_HEADER)) as $header) {
            if (preg_match('/^total=([1-9]\d{8,14}),short=(yes|no)$/', (string) $header, $found) === 1) {
                $this->reports->record($actorId, new ReportedMemory((int) $found[1], $found[2] === 'yes'));
            }
        }
    }
}
