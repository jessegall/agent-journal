<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use InvalidArgumentException;

/**
 * The file in the repository with the counts of the last release for each recording, and the increases that were meant.
 */
final readonly class ReplayBase
{
    /**
     * @param  array<string, array<string, mixed>>  $recordings
     */
    public function __construct(public array $recordings) {}

    /**
     * The counts for the recording; null when it has none.
     */
    public function countsOf(string $recording): HeldCounts|null
    {
        return isset($this->recordings[$recording]) ? HeldCounts::kept($this->recordings[$recording]) : null;
    }

    /**
     * The counts of the recording are made anew from these plays of one version, the most of each number.
     *
     * @param  non-empty-list<array<string, mixed>>  $reports
     */
    public function withPlays(string $recording, array $reports): self
    {
        $held = array_map(HeldCounts::of(...), $reports);
        $most = array_reduce(
            array_slice($held, 1),
            static fn (HeldCounts $most, HeldCounts $play): HeldCounts => $most->most($play),
            $held[0],
        );

        return new self([...$this->recordings, $recording => [...$most->toArray(), 'accepted' => []]]);
    }

    /**
     * Takes the numbers of this kind from the play, and keeps why.
     *
     * @param  array<string, mixed>  $report
     *
     * @throws InvalidArgumentException when the recording has no counts, or the play no such kind
     */
    public function withAccepted(string $recording, array $report, string $kind, string $why): self
    {
        $kept = $this->recordings[$recording]
            ?? throw new InvalidArgumentException("There are no counts of {$recording} yet: make them with --base.");

        $now = HeldCounts::of($report)->toArray();
        $taken = [];

        foreach (['all', 'one', 'errors'] as $part) {
            if (isset($now[$part][$kind])) {
                $taken[$part] = [
                    'before' => $kept[$part][$kind] ?? null,
                    'now' => $now[$part][$kind],
                ];
                $kept[$part][$kind] = $now[$part][$kind];
            }
        }

        if ($taken === []) {
            throw new InvalidArgumentException("The last play has no kind named {$kind}.");
        }

        $kept['accepted'][] = [
            'kind' => $kind,
            'why' => $why,
            'numbers' => $taken,
        ];

        return new self([...$this->recordings, $recording => $kept]);
    }
}
