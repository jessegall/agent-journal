<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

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
        foreach ($this->origins->originsOf([$actorId]) as $origin) {
            return new Some(__('inboxes.mcp.tools.outsider', [
                'name' => $this->names->nameOf($actorId),
                'journal' => $origin->journalName,
            ]));
        }

        return new None();
    }
}
