<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * One part a screen does not show, with the names its line holds.
 */
final readonly class LeftOutNote
{
    /**
     * @param  LeftOutReason  $reason
     * @param  list<string>  $names
     */
    public function __construct(public LeftOutReason $reason, public array $names = []) {}

    /**
     * The note as a made screen keeps it.
     *
     * @param  array{reason: string, names?: list<string>}  $note
     * @return self
     */
    public static function stored(array $note): self
    {
        return new self(LeftOutReason::from($note['reason']), $note['names'] ?? []);
    }
}
