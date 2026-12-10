<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\States\Data\PendingSkillRead;

/**
 * The requests to read a skill still waiting for their read, in the order they were made.
 *
 * @deprecated
 */
final class PendingSkillReadList extends Data
{
    /**
     * @param  list<PendingSkillRead>  $reads
     */
    public function __construct(
        #[DataCollectionOf(PendingSkillRead::class)]
        public readonly array $reads = [],
    ) {}

    public function holds(string $request): bool
    {
        return array_any($this->reads, fn (PendingSkillRead $read) => $read->request === $request);
    }

    public function adding(PendingSkillRead $read): self
    {
        return new self([...$this->reads, $read]);
    }

    /**
     * The requests a read of the skill at that moment leaves waiting.
     */
    public function withoutRepliedBy(string $skillKey, int $atMicroseconds): self
    {
        $reads = collect($this->reads)->reject(fn (PendingSkillRead $read) => $read->isRepliedBy($skillKey, $atMicroseconds))->all();

        return new self(array_values($reads));
    }

    /**
     * The requests a read of the skill at that moment answers.
     *
     * @return list<string>
     */
    public function repliedBy(string $skillKey, int $atMicroseconds): array
    {
        $replied = array_filter(
            $this->reads,
            fn (PendingSkillRead $read) => $read->isRepliedBy($skillKey, $atMicroseconds),
        );

        $requests = array_map(fn (PendingSkillRead $read) => $read->request, $replied);

        return array_values($requests);
    }

    /**
     * The skills still waiting, each once, in the order they were requested.
     *
     * @return list<string>
     */
    public function skills(): array
    {
        $skills = array_map(fn (PendingSkillRead $read) => $read->skill, $this->reads);
        $unique = array_unique($skills);

        return array_values($unique);
    }
}
