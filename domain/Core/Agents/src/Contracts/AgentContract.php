<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\CopyLagData;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\UsedChoiceData;

/**
 * An agent as other domains get it: the actor it is, its names and what it runs on.
 */
interface AgentContract extends Actor, ApiRecord
{
    /**
     * The actor the agent is.
     */
    public string $actorId { get; }

    /**
     * The account it signs in with.
     */
    public string $accountId { get; }

    /**
     * The agent that started it; none for one no other agent started.
     *
     * @var Option<string>
     */
    public Option $parentId { get; }

    /**
     * The subject the agent was started for, when it was started by another agent.
     *
     * @var Option<string>
     */
    public Option $originSubject { get; }

    /**
     * The person the agent works for; none for an agent made before agents had owners.
     *
     * @var Option<string>
     */
    public Option $ownerActorId { get; }

    /**
     * The number that names it.
     */
    public int $number { get; }

    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * The class of the driver it runs on.
     *
     * @var class-string<Driver>
     */
    public string $driver { get; }

    /**
     * The model its driver runs.
     */
    public DriverModel $model { get; }

    /**
     * The model its driver last said it works on, by the driver's name of it; none while it said none.
     *
     * @var Option<string>
     */
    public Option $reportedModel { get; }

    /**
     * How hard the model thinks.
     */
    public DriverEffort $effort { get; }

    /**
     * How many tokens its context holds before it is compacted; 0 leaves it to its driver.
     */
    public int $compactWindow { get; }

    /**
     * The window its driver last reported to compact at, 0 when that chooses it itself; none when it never reported one.
     *
     * @var Option<int>
     */
    public Option $usedCompactWindow { get; }

    /**
     * The Git branch it works on, as its driver last reported it; none outside Git.
     *
     * @var Option<string>
     */
    public Option $branch { get; }

    /**
     * How far its own copy of the project lies behind the branch it was made from; none while nobody counted.
     *
     * @var Option<CopyLagData>
     */
    public Option $copyLag { get; }

    /**
     * What it is there for, such as Code reviewer; none for an agent nobody gave a job as it started.
     *
     * @var Option<string>
     */
    public Option $role { get; }

    /**
     * What its last turn ran on; none for an agent that had none yet.
     *
     * @var Option<UsedChoiceData>
     */
    public Option $usedChoice { get; }

    /**
     * What the agent goes on with once its program starts again; none when nothing was chosen while it was open.
     *
     * @var Option<UsedChoiceData>
     */
    public Option $nextChoice { get; }

    /**
     * What the agent had before the choice it now runs on, until a turn ran on that; none otherwise.
     *
     * @var Option<UsedChoiceData>
     */
    public Option $previousChoice { get; }

    /**
     * Whether its driver started it as a child agent of its own, outside the journal.
     */
    public bool $isNative { get; }

    /**
     * Whether it works in its container; an agent on a local account works on the user's machine.
     */
    public bool $worksInAgentContainer { get; }

    public bool $isDismissed { get; }

    /**
     * Whether a user lets it start agents.
     */
    public bool $startsAgents { get; }

    /**
     * Whether a user lets it answer the questions of the agents it started.
     */
    public bool $answersChildQuestions { get; }

    /**
     * Whether a user lets it hear of new errors of the journal.
     */
    public bool $hearsJournalErrors { get; }

    /**
     * Whether it is shown as taking none of its news.
     */
    public bool $isNewsUntaken { get; }

    /**
     * What a screen calls the model it works on: with the version once its driver reported it, else the chosen model.
     */
    public function modelLabel(): string;

    /**
     * Whether a page offers its model and effort to choose: not for a child agent of a driver, nor for a driver that
     * keeps its own settings.
     */
    public function hasChoosableSettings(): bool;

    /**
     * How many commits of its branch the agent's own copy misses; none while it misses none.
     *
     * @return Option<int>
     */
    public function commitsBehind(): Option;
}
