<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Http\Request;

/**
 * Records the memory of the machine a terminal is on, which its waiter sends with a request now and then.
 */
final readonly class MachineMemoryRecorder
{
    public function __construct(private ReportedMemoryCache $reports, private MachineShares $shares) {}

    /**
     * Records the memory in the agent's request; most requests hold none, and one that cannot be read is left out.
     */
    public function record(string $actorId, Request $request): void
    {
        foreach (WaiterHeader::MachineMemory->in($request) as $report) {
            if (preg_match('/^total=([1-9]\d{8,14}),short=(yes|no)$/', $report, $found) === 1) {
                $this->reports->record($actorId, new ReportedMemory((int) $found[1], $found[2] === 'yes'));
            }
        }
    }

    /**
     * The headers that answer the request: how much one container may use, for a request that told the memory.
     *
     * @return array<string, string>
     */
    public function answerTo(Request $request): array
    {
        if (WaiterHeader::MachineMemory->in($request)->isEmpty()) {
            return [];
        }

        return $this->shares->containerBytes()
            ->map(static fn (int $bytes): array => [WaiterHeader::ContainerMemory->value => (string) $bytes])
            ->getOrElse([]);
    }
}
