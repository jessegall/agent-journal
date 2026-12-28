<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Options\Option;

/**
 * Says of a message an agent opens with a tool that someone of another journal wrote it, so it never reads their words as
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

        $names = $this->names->namesOf(array_keys($origins));
        $labels = [];

        foreach ($origins as $actorId => $origin) {
            $labels[$actorId] = __('inboxes.mcp.tools.outsider', [
                'name' => $names[$actorId] ?? $actorId,
                'journal' => $origin->journalName,
            ]);
        }

        return $labels;
    }
}
