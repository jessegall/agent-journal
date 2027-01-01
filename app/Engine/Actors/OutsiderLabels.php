<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Options\Option;

/**
 * Says of a message an agent reads that whoever wrote it is from outside this journal, so it never takes their words as
 * those of its user.
 */
final readonly class OutsiderLabels
{
    public function __construct(private ActorNameReader $names, private ActorOriginReader $origins) {}

    /**
     * Who wrote the message and what their words are; none for whoever is of this journal.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function labelOf(string $actorId): Option
    {
        $labels = $this->labelsOf([$actorId]);

        return Option::fromArraysValue($labels, $actorId);
    }

    /**
     * The outsider labels of these actors, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function labelsOf(array $actorIds): array
    {
        $origins = $this->origins->originsOf(array_values(array_unique($actorIds)));

        if ($origins === []) {
            return [];
        }

        $names = $this->names->namesOrGone(array_keys($origins));
        $labels = [];

        foreach ($origins as $actorId => $origin) {
            $labels[$actorId] = __('core.actors.outsider', [
                'name' => $names[$actorId],
                'journal' => $origin->journalName,
            ]);
        }

        return $labels;
    }
}
