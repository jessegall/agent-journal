<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Enums\OwnerGroupRank;

/**
 * What the records of some actors stand under in a list: a chat with the agent in it, or a group such as the users.
 */
final readonly class OwnerGroup
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  OwnerGroupRank  $rank
     * @param  Icon  $icon
     * @param  Option<string>  $detail  who works there, beside its name
     * @param  Option<DriverMarkData>  $mark  the mark of the agent's driver, in place of the icon
     * @param  Option<OwnerGroupAgent>  $agent  the one whose records do not name it, as the group does already
     * @param  bool  $isGone  whether its agent was deleted
     * @param  list<PageActionData>  $actions  where its chat and its agent open
     */
    public function __construct(
        public string $key,
        public string $label,
        public OwnerGroupRank $rank,
        public Icon $icon,
        public Option $detail = new None(),
        public Option $mark = new None(),
        public Option $agent = new None(),
        public bool $isGone = false,
        public array $actions = [],
    ) {}

    /**
     * Whether the records of the actor name it, as the group does not.
     */
    public function isNamedOnRecords(string $actorId): bool
    {
        return $this->agent->filter(static fn (OwnerGroupAgent $agent): bool => $agent->actorId === $actorId)->isEmpty();
    }

    /**
     * The group with the action before its others.
     */
    public function withFirstAction(PageActionData $action): self
    {
        return clone ($this, ['actions' => [$action, ...$this->actions]]);
    }
}
