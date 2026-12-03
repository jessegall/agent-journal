<?php

declare(strict_types=1);

namespace App\States\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The requests to read a skill still waiting for their read, in the order they were made.
 */
final class PendingSkillReads extends Data
{
    /**
     * @param  list<PendingSkillRead>  $reads
     */
    public function __construct(
        #[DataCollectionOf(PendingSkillRead::class)]
        public readonly array $reads = [],
    ) {}

    public function holds(string $ask): bool
    {
        return array_any($this->reads, fn (PendingSkillRead $read) => $read->ask === $ask);
    }

    public function adding(PendingSkillRead $read): self
    {
        return new self([...$this->reads, $read]);
    }

    /**
     * The requests a read of the skill at that moment leaves waiting.
     */
    public function withoutAnsweredBy(string $skillKey, int $atMicroseconds): self
    {
        $reads = array_filter(
            $this->reads,
            fn (PendingSkillRead $read) => ! $read->isAnsweredBy($skillKey, $atMicroseconds),
        );

        return new self(array_values($reads));
    }

    /**
     * The requests a read of the skill at that moment answers.
     *
     * @return list<string>
     */
    public function answeredBy(string $skillKey, int $atMicroseconds): array
    {
        $answered = array_filter(
            $this->reads,
            fn (PendingSkillRead $read) => $read->isAnsweredBy($skillKey, $atMicroseconds),
        );

        return array_values(array_map(fn (PendingSkillRead $read) => $read->ask, $answered));
    }

    /**
     * The skills still waiting, each once, in the order they were requested.
     *
     * @return list<string>
     */
    public function skills(): array
    {
        return array_values(array_unique(array_map(fn (PendingSkillRead $read) => $read->skill, $this->reads)));
    }
}
