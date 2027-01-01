<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use Domain\Profiles\Data\ProfileAccessData;

/**
 * A profile as other domains get it: its name and what an agent on it runs.
 */
interface ProfileContract extends ApiRecord
{
    /**
     * The name it goes by.
     */
    public string $name { get; }

    /**
     * What it is for, in a line for people; none while nobody wrote one.
     *
     * @var Option<string>
     */
    public Option $description { get; }

    /**
     * The instructions of its agents.
     */
    public string $brief { get; }

    /**
     * The driver its agents run when it has usage left.
     */
    public AccountProvider $driver { get; }

    /**
     * The model its agents run.
     */
    public string $model { get; }

    /**
     * How hard the model thinks.
     */
    public string $effort { get; }

    /**
     * What its agents may use.
     */
    public ProfileAccessData $access { get; }

    /**
     * The image its agents start on; none for the bare agent image.
     *
     * @var Option<string>
     */
    public Option $toolkitImageId { get; }

    /**
     * What its agents run on: the preferred driver's model and effort, with those of the other drivers to take when that
     * one has no usage left.
     */
    public function agentChoice(): AgentChoice;

    /**
     * Each address its agents may reach besides the web, with its port.
     *
     * @return list<string>
     */
    public function addressLabels(): array;

    /**
     * Whether its agents may change files.
     */
    public function writesFiles(): bool;
}
