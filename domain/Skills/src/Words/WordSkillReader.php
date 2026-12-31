<?php

declare(strict_types=1);

namespace Domain\Skills\Words;

use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Dto\TriggerFacts;
use Domain\Skills\Dto\SkillWordMatch;
use Domain\Skills\Publishing\PinnedSkillReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which skills an agent is asked for by the words of the messages it is shown.
 */
#[Scoped]
final readonly class WordSkillReader
{
    public function __construct(private SkillTriggerIndex $index, private PinnedSkillReader $skills) {}

    /**
     * The skills the messages ask the agent for, by their id, without those its profile or rights leave out.
     *
     * @param  string  $actorId
     * @param  list<MessageFacts>  $shown
     * @return array<string, SkillWordMatch>
     */
    public function matchesFor(string $actorId, array $shown): array
    {
        $found = $this->index->matching($actorId, $shown);

        if ($found === []) {
            return [];
        }

        $leftOut = $this->skills->leftOutKeysOf($actorId);

        return array_filter(
            $found,
            static fn (SkillWordMatch $match): bool => ! $match->shippedKey
                ->filter(static fn (string $key): bool => in_array($key, $leftOut, true))
                ->isDefined(),
        );
    }

    /**
     * The words of what happened for each skill it asks the agent for, without those its profile or rights leave out.
     *
     * @param  string  $key
     * @param  TriggerFacts  $facts
     * @return array<string, string>
     */
    public function momentsFor(string $key, TriggerFacts $facts): array
    {
        $found = $this->index->happening($key, $facts);

        if ($found === []) {
            return [];
        }

        $leftOut = $this->skills->leftOutKeysOf($facts->actorId);
        $moments = [];

        foreach ($found as $match) {
            $isLeftOut = $match->shippedKey->filter(static fn (string $shipped): bool => in_array($shipped, $leftOut, true));

            if ($isLeftOut->isEmpty()) {
                $moments[$match->skillId] = $match->moment;
            }
        }

        return $moments;
    }
}
