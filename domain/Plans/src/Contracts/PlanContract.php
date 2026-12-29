<?php

declare(strict_types=1);

namespace Domain\Plans\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Domain\Plans\Dto\PlanPhase;
use Domain\Plans\Enums\PlanStatus;

/**
 * A plan as other domains get it: its number and title, whose it is and where it stands.
 */
interface PlanContract extends ApiRecord
{
    /**
     * The number that names it.
     */
    public int $number { get; }

    /**
     * What it is to reach, in one line.
     */
    public string $title { get; }

    /**
     * Where the plan stands.
     */
    public PlanStatus $status { get; }

    /**
     * The actor the plan belongs to.
     */
    public string $actorId { get; }

    /**
     * The actor id of the user who approved it, if a user did.
     *
     * @var Option<string>
     */
    public Option $approvedByActorId { get; }

    /**
     * The address of its page.
     */
    public function address(): string;

    /**
     * The ids of its tasks, in the order of its phases; that of a deleted task stays among them.
     *
     * @return list<string>
     *
     * @throws RelationNotSelected when the tasks were not selected
     */
    public function taskIds(): array;

    /**
     * Its phases in their order.
     *
     * @return list<PlanPhase>
     *
     * @throws RelationNotSelected when the tasks were not selected
     */
    public function phasesInOrder(): array;
}
